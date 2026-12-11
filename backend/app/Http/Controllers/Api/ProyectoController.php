<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\ProjectAccess;
use App\Services\ProjectFinance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProyectoController extends Controller
{
    private const ESTADOS_PROPUESTA = ['propuesta_enviada', 'rechazada', 'aceptada'];
    private const ESTADOS_PROYECTO = ['propuesta', 'rechazada', 'aprobado', 'en_ejecucion', 'finalizado'];

    public function index(Request $request): JsonResponse
    {
        $query = Proyecto::query();

        if ($request->filled('cliente_id')) {
            $query->where('cliente_id', $request->input('cliente_id'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $projectIds = ProjectAccess::projectIdsFor($request->user());
        if ($projectIds !== null) {
            $query->whereIn('_id', $projectIds);
        }

        return response()->json([
            'estado' => true,
            'datos' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        // Regla: presupuesto inicial y tiempos obligatorios para definir/iniciar proyecto
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'cliente_id' => ['required', 'string'],
            'gestor_id' => [$request->user()->rol === 'admin' ? 'required' : 'nullable', 'string'],
            'presupuesto_inicial' => ['required', 'numeric', 'min:0.01'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'duracion_dias' => ['nullable', 'integer', 'min:1'],
            'tecnologias' => ['nullable', 'array'],
            'equipo' => ['nullable', 'array'],
            'anticipos_totales' => ['nullable', 'numeric', 'min:0'],
            'costos_totales' => ['nullable', 'numeric', 'min:0'],
            'total_facturado' => ['nullable', 'numeric', 'min:0'],
            'total_pagado' => ['nullable', 'numeric', 'min:0'],
            'dias_transcurridos' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($request->user()->rol === 'gestor') {
            $validated['gestor_id'] = (string) $request->user()->getKey();
        } elseif (! empty($validated['gestor_id'])) {
            $gestor = Usuario::find($validated['gestor_id']);
            if (! $gestor || $gestor->rol !== 'gestor' || ! $gestor->activo) {
                return response()->json(['estado' => false, 'mensaje' => 'El gestor asignado no existe o está inactivo'], 422);
            }
        }

        $validated['estado_propuesta'] = 'propuesta_enviada';
        $validated['estado'] = 'propuesta';
        $validated['costos_totales'] = $validated['costos_totales'] ?? 0;
        $validated['anticipos_totales'] = $validated['anticipos_totales'] ?? 0;
        $validated['total_facturado'] = $validated['total_facturado'] ?? 0;
        $validated['total_pagado'] = $validated['total_pagado'] ?? 0;
        $validated['dias_transcurridos'] = $validated['dias_transcurridos'] ?? 0;
        $validated['solicitudes_cambio'] = [];

        $calculados = $this->calcularFinanzasYAlertas($validated);
        $datosGuardar = array_merge($validated, $calculados);

        $proyecto = Proyecto::create($datosGuardar);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Propuesta de proyecto registrada correctamente (pendiente de aprobación del cliente)',
            'datos' => $proyecto,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Proyecto no encontrado',
            ], 404);
        }

        $this->authorizeProjectAccess($request, $proyecto);

        return response()->json([
            'estado' => true,
            'datos' => $proyecto,
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Proyecto no encontrado',
            ], 404);
        }

        $this->authorizeProjectAccess($request, $proyecto);

        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'cliente_id' => ['sometimes', 'required', 'string'],
            'gestor_id' => [$request->user()->rol === 'admin' ? 'nullable' : 'prohibited', 'string'],
            'presupuesto_inicial' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'costos_totales' => ['nullable', 'numeric', 'min:0'],
            'anticipos_totales' => ['nullable', 'numeric', 'min:0'],
            'total_facturado' => ['nullable', 'numeric', 'min:0'],
            'total_pagado' => ['nullable', 'numeric', 'min:0'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_fin' => ['sometimes', 'required', 'date'],
            'duracion_dias' => ['nullable', 'integer', 'min:1'],
            'dias_transcurridos' => ['nullable', 'integer', 'min:0'],
            'tecnologias' => ['nullable', 'array'],
            'equipo' => ['nullable', 'array'],
            'estado' => ['nullable', 'string', Rule::in(self::ESTADOS_PROYECTO)],
            'motivo_rechazo' => ['nullable', 'string'],
        ]);

        if (! empty($validated['gestor_id'])) {
            $gestor = Usuario::find($validated['gestor_id']);
            if (! $gestor || $gestor->rol !== 'gestor' || ! $gestor->activo) {
                return response()->json(['estado' => false, 'mensaje' => 'El gestor asignado no existe o está inactivo'], 422);
            }
        }

        $camposDePropuesta = ['nombre', 'descripcion', 'cliente_id', 'presupuesto_inicial', 'fecha_inicio', 'fecha_fin', 'duracion_dias'];
        $modificaPropuesta = count(array_intersect($camposDePropuesta, array_keys($validated))) > 0;

        if ($modificaPropuesta && $proyecto->estado === 'finalizado') {
            return response()->json([
                'estado' => false,
                'mensaje' => 'No se puede modificar una propuesta de un proyecto finalizado',
            ], 422);
        }

        if ($modificaPropuesta && $proyecto->estado_propuesta === 'aceptada') {
            $validated['estado_propuesta'] = 'propuesta_enviada';
            $validated['estado'] = 'propuesta';
            $validated['motivo_rechazo'] = null;
        }

        // Regla: solo pasa a aprobado/en_ejecucion si la propuesta está aceptada
        $nuevoEstadoPropuesta = $validated['estado_propuesta'] ?? $proyecto->estado_propuesta;
        $nuevoEstadoProyecto = $validated['estado'] ?? $proyecto->estado;

        if ($nuevoEstadoPropuesta === 'aceptada' && $proyecto->estado === 'propuesta') {
            $validated['estado'] = $validated['estado'] ?? 'aprobado';
            $nuevoEstadoProyecto = $validated['estado'];
        }

        if (in_array($nuevoEstadoProyecto, ['aprobado', 'en_ejecucion'], true) && $nuevoEstadoPropuesta !== 'aceptada') {
            return response()->json([
                'estado' => false,
                'mensaje' => 'El proyecto solo puede aprobarse o iniciarse cuando el cliente acepte la propuesta',
            ], 422);
        }

        $estadoActual = array_merge($proyecto->toArray(), $validated);
        $calculados = $this->calcularFinanzasYAlertas($estadoActual);

        $proyecto->update(array_merge($validated, $calculados));

        return response()->json([
            'estado' => true,
            'mensaje' => 'Proyecto actualizado correctamente',
            'datos' => $proyecto,
        ]);
    }

    public function decidirPropuesta(Request $request, string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }

        $this->authorizeProjectAccess($request, $proyecto);

        if ($proyecto->estado_propuesta !== 'propuesta_enviada') {
            return response()->json(['estado' => false, 'mensaje' => 'La propuesta ya fue respondida'], 422);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['aceptar', 'rechazar'])],
            'motivo_rechazo' => ['nullable', 'required_if:decision,rechazar', 'string', 'max:1000'],
        ]);

        $aceptada = $validated['decision'] === 'aceptar';
        $proyecto->update([
            'estado_propuesta' => $aceptada ? 'aceptada' : 'rechazada',
            'estado' => $aceptada ? 'aprobado' : 'rechazada',
            'motivo_rechazo' => $aceptada ? null : $validated['motivo_rechazo'],
        ]);

        return response()->json([
            'estado' => true,
            'mensaje' => $aceptada ? 'Propuesta aceptada' : 'Propuesta rechazada',
            'datos' => $proyecto,
        ]);
    }

    public function solicitarCambio(Request $request, string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }

        $this->authorizeProjectAccess($request, $proyecto);

        $validated = $request->validate([
            'descripcion' => ['required', 'string', 'max:1000'],
            'impacto_estimado' => ['nullable', 'numeric', 'min:0'],
        ]);

        $solicitud = [
            'id' => uniqid('sol_', true),
            'proyecto_id' => (string) $proyecto->getKey(),
            'descripcion' => $validated['descripcion'],
            'impacto_estimado' => (float) ($validated['impacto_estimado'] ?? 0),
            'estado' => 'pendiente_revision',
            'fecha' => now()->toIso8601String(),
        ];

        $solicitudes = $proyecto->solicitudes_cambio ?? [];
        $solicitudes[] = $solicitud;
        $proyecto->update(['solicitudes_cambio' => $solicitudes]);

        $cliente = $this->clientProfileForProject($proyecto);
        if ($cliente) {
            $solicitudesCliente = $cliente->solicitudes_cambio ?? [];
            $solicitudesCliente[] = $solicitud;
            $cliente->update(['solicitudes_cambio' => $solicitudesCliente]);
        }

        return response()->json([
            'estado' => true,
            'mensaje' => 'Solicitud de cambio registrada',
            'datos' => $solicitud,
        ], 201);
    }

    public function resolverSolicitud(Request $request, string $id, string $solicitudId): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }

        $this->authorizeProjectAccess($request, $proyecto);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['aprobar', 'rechazar'])],
            'respuesta' => ['nullable', 'string', 'max:1000'],
        ]);

        $solicitudes = $proyecto->solicitudes_cambio ?? [];
        $encontrada = false;

        foreach ($solicitudes as &$solicitud) {
            if (($solicitud['id'] ?? null) !== $solicitudId) {
                continue;
            }

            $aprobada = $validated['decision'] === 'aprobar';
            $solicitud['estado'] = $aprobada ? 'aprobada' : 'rechazada';
            $solicitud['respuesta'] = $validated['respuesta'] ?? ($aprobada ? 'Cambio aprobado.' : 'Cambio rechazado.');
            $solicitud['resuelta_por'] = (string) $request->user()->getKey();
            $solicitud['resuelta_en'] = now()->toIso8601String();

            $impacto = (float) ($solicitud['impacto_estimado'] ?? 0);
            if ($aprobada && $impacto > 0) {
                $folio = 'CAMBIO-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $solicitudId), -12));
                $factura = Factura::firstOrCreate(
                    ['solicitud_cambio_id' => $solicitudId],
                    [
                        'proyecto_id' => (string) $proyecto->getKey(),
                        'cliente_id' => $proyecto->cliente_id,
                        'folio' => $folio,
                        'monto' => $impacto,
                        'monto_pagado' => 0,
                        'moneda' => 'MXN',
                        'estado_pago' => 'pendiente',
                        'fecha_emision' => now()->toDateString(),
                    ],
                );

                $solicitud['factura_id'] = (string) $factura->getKey();
                $solicitud['folio_factura'] = $factura->folio;
                $solicitud['respuesta'] .= ' Se generó la factura ' . $factura->folio . ' por $' . number_format($impacto, 2) . ' MXN.';
            }

            $encontrada = true;
            break;
        }
        unset($solicitud);

        if (! $encontrada) {
            return response()->json(['estado' => false, 'mensaje' => 'Solicitud de cambio no encontrada'], 404);
        }

        $proyecto->update(['solicitudes_cambio' => $solicitudes]);
        ProjectFinance::recalculate($proyecto);

        $cliente = $this->clientProfileForProject($proyecto);
        if ($cliente) {
            $cliente->update(['solicitudes_cambio' => $solicitudes]);
        }

        return response()->json([
            'estado' => true,
            'mensaje' => 'Solicitud de cambio evaluada',
            'datos' => $proyecto,
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Proyecto no encontrado',
            ], 404);
        }

        $proyecto->delete();

        return response()->json([
            'estado' => true,
            'mensaje' => 'Proyecto eliminado correctamente',
        ]);
    }

    private function calcularFinanzasYAlertas(array $data): array
    {
        $presupuesto = (float) ($data['presupuesto_inicial'] ?? 0);
        $costos = (float) ($data['costos_totales'] ?? 0);
        $anticipos = (float) ($data['anticipos_totales'] ?? 0);
        $facturado = (float) ($data['total_facturado'] ?? 0);
        $pagado = (float) ($data['total_pagado'] ?? 0);
        $diasTranscurridos = (int) ($data['dias_transcurridos'] ?? 0);
        $duracionDias = $data['duracion_dias'] ?? null;

        // Saldo pendiente considerando anticipos y pagos realizados
        $basePorCobrar = max($facturado, $presupuesto);
        $saldoPendiente = max(0, round($basePorCobrar - $anticipos - $pagado, 2));

        $alertas = [];

        if ($costos > $presupuesto) {
            $alertas[] = [
                'tipo' => 'sobrecosto',
                'mensaje' => 'Los costos totales superan el presupuesto inicial',
                'diferencia' => round($costos - $presupuesto, 2),
            ];
        }

        if ($duracionDias !== null && $diasTranscurridos > (int) $duracionDias) {
            $alertas[] = [
                'tipo' => 'retraso',
                'mensaje' => 'El tiempo invertido supera la duración planificada',
                'dias_excedidos' => $diasTranscurridos - (int) $duracionDias,
            ];
        }

        if ($saldoPendiente > 0 && $facturado > ($anticipos + $pagado)) {
            $alertas[] = [
                'tipo' => 'pago_pendiente',
                'mensaje' => 'Existen montos facturados pendientes o atrasados de pago por parte del cliente',
                'saldo_pendiente' => $saldoPendiente,
            ];
        }

        return [
            'saldo_pendiente' => $saldoPendiente,
            'alertas_riesgo' => $alertas,
        ];
    }

    private function authorizeProjectAccess(Request $request, Proyecto $proyecto): void
    {
        ProjectAccess::authorize($request->user(), $proyecto);
    }

    private function clientProfileForProject(Proyecto $proyecto): ?Cliente
    {
        return Cliente::where('usuario_id', (string) $proyecto->cliente_id)->first()
            ?? Cliente::find((string) $proyecto->cliente_id);
    }
}