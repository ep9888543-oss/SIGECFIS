<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\ProjectAccess;
use App\Services\ProjectActivity;
use App\Services\ProjectFinance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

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
        ProjectActivity::registrar((string) $proyecto->getKey(), 'proyecto_creado', 'Se registró una propuesta de proyecto.', $request->user(), [], $proyecto->toArray());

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
        $anterior = $proyecto->toArray();
        $proyecto->update([
            'estado_propuesta' => $aceptada ? 'aceptada' : 'rechazada',
            'estado' => $aceptada ? 'aprobado' : 'rechazada',
            'motivo_rechazo' => $aceptada ? null : $validated['motivo_rechazo'],
        ]);
        ProjectActivity::registrar((string) $proyecto->getKey(), 'propuesta_' . ($aceptada ? 'aceptada' : 'rechazada'), 'El cliente decidió sobre la propuesta.', $request->user(), $anterior, $proyecto->toArray());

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
            'tipo' => ['nullable', 'string', Rule::in(['funcional', 'tecnico', 'visual', 'integracion'])],
            'prioridad' => ['nullable', 'string', Rule::in(['baja', 'media', 'alta', 'critica'])],
            'impacto_estimado' => ['nullable', 'numeric', 'min:0'],
            'horas_adicionales' => ['nullable', 'numeric', 'min:0'],
            'dias_adicionales' => ['nullable', 'integer', 'min:0'],
        ]);

        $solicitud = [
            'id' => uniqid('sol_', true),
            'proyecto_id' => (string) $proyecto->getKey(),
            'descripcion' => $validated['descripcion'],
            'tipo' => $validated['tipo'] ?? 'funcional',
            'prioridad' => $validated['prioridad'] ?? 'media',
            'impacto_estimado' => (float) ($validated['impacto_estimado'] ?? 0),
            'horas_adicionales' => (float) ($validated['horas_adicionales'] ?? 0),
            'dias_adicionales' => (int) ($validated['dias_adicionales'] ?? 0),
            'estado' => 'pendiente_revision',
            'fecha' => now()->toIso8601String(),
        ];

        $solicitudes = $proyecto->solicitudes_cambio ?? [];
        $solicitudes[] = $solicitud;
        $anterior = $proyecto->toArray();
        $proyecto->update(['solicitudes_cambio' => $solicitudes]);
        ProjectActivity::registrar((string) $proyecto->getKey(), 'solicitud_cambio_creada', 'Se registró una solicitud de cambio.', $request->user(), $anterior, ['solicitudes_cambio' => $solicitudes]);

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
            'costo_adicional' => ['nullable', 'numeric', 'min:0'],
            'horas_adicionales' => ['nullable', 'numeric', 'min:0'],
            'dias_adicionales' => ['nullable', 'integer', 'min:0'],
        ]);

        $solicitudes = $proyecto->solicitudes_cambio ?? [];
        $encontrada = false;
        $impactoAprobado = 0.0;
        $horasAprobadas = 0.0;
        $diasAprobados = 0;

        foreach ($solicitudes as &$solicitud) {
            if (($solicitud['id'] ?? null) !== $solicitudId) {
                continue;
            }

            $aprobada = $validated['decision'] === 'aprobar';
            $solicitud['estado'] = $aprobada ? 'aprobada' : 'rechazada';
            $solicitud['respuesta'] = $validated['respuesta'] ?? ($aprobada ? 'Cambio aprobado.' : 'Cambio rechazado.');
            $solicitud['resuelta_por'] = (string) $request->user()->getKey();
            $solicitud['resuelta_en'] = now()->toIso8601String();

            $impacto = (float) ($validated['costo_adicional'] ?? $solicitud['impacto_estimado'] ?? 0);
            $horas = (float) ($validated['horas_adicionales'] ?? $solicitud['horas_adicionales'] ?? 0);
            $dias = (int) ($validated['dias_adicionales'] ?? $solicitud['dias_adicionales'] ?? 0);
            $solicitud['costo_adicional_aprobado'] = $aprobada ? $impacto : 0;
            $solicitud['horas_adicionales_aprobadas'] = $aprobada ? $horas : 0;
            $solicitud['dias_adicionales_aprobados'] = $aprobada ? $dias : 0;
            $impactoAprobado = $aprobada ? $impacto : 0.0;
            $horasAprobadas = $aprobada ? $horas : 0.0;
            $diasAprobados = $aprobada ? $dias : 0;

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

        $anteriores = $proyecto->solicitudes_cambio ?? [];
        $ajustesProyecto = ['solicitudes_cambio' => $solicitudes];
        if ($impactoAprobado > 0) {
            $ajustesProyecto['presupuesto_inicial'] = round((float) ($proyecto->presupuesto_inicial ?? 0) + $impactoAprobado, 2);
        }
        if ($diasAprobados > 0) {
            $duracionActual = (int) ($proyecto->duracion_dias ?? 0);
            $ajustesProyecto['duracion_dias'] = $duracionActual + $diasAprobados;
            if (! empty($proyecto->fecha_fin)) {
                $ajustesProyecto['fecha_fin'] = Carbon::parse($proyecto->fecha_fin)->addDays($diasAprobados)->toDateString();
            }
        }
        $proyecto->update($ajustesProyecto);
        ProjectFinance::recalculate($proyecto);
        ProjectActivity::registrar((string) $proyecto->getKey(), 'solicitud_cambio_resuelta', 'Solicitud de cambio ' . $solicitudId . ' evaluada.', $request->user(), ['solicitudes_cambio' => $anteriores], ['solicitudes_cambio' => $solicitudes]);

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

    public function cerrar(Request $request, string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }

        $this->authorizeProjectAccess($request, $proyecto);

        if ($proyecto->estado_propuesta !== 'aceptada') {
            return response()->json(['estado' => false, 'mensaje' => 'Solo se puede cerrar un proyecto cuya propuesta fue aceptada'], 422);
        }

        $pendientes = collect($proyecto->solicitudes_cambio ?? [])
            ->contains(fn (array $solicitud) => in_array($solicitud['estado'] ?? '', ['pendiente_revision', 'en_evaluacion'], true));

        if ($pendientes) {
            return response()->json(['estado' => false, 'mensaje' => 'No se puede cerrar con solicitudes de cambio pendientes'], 422);
        }

        $anterior = $proyecto->toArray();
        $proyecto->update([
            'estado' => 'finalizado',
            'cerrado_en' => now()->toIso8601String(),
            'cerrado_por' => (string) $request->user()->getKey(),
        ]);
        ProjectActivity::registrar((string) $proyecto->getKey(), 'proyecto_cerrado', 'El proyecto fue cerrado formalmente.', $request->user(), $anterior, $proyecto->toArray());

        return response()->json(['estado' => true, 'mensaje' => 'Proyecto cerrado formalmente', 'datos' => $proyecto]);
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