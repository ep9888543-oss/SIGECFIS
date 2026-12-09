<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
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
            'gestor_id' => ['nullable', 'string'],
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

    public function show(string $id): JsonResponse
    {
        $proyecto = Proyecto::find($id);

        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Proyecto no encontrado',
            ], 404);
        }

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

        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'cliente_id' => ['sometimes', 'required', 'string'],
            'gestor_id' => ['nullable', 'string'],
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
            'estado_propuesta' => ['nullable', 'string', Rule::in(self::ESTADOS_PROPUESTA)],
            'estado' => ['nullable', 'string', Rule::in(self::ESTADOS_PROYECTO)],
            'motivo_rechazo' => ['nullable', 'string'],
        ]);

        // Regla: solo pasa a aprobado/en_ejecucion si la propuesta está aceptada
        $nuevoEstadoPropuesta = $validated['estado_propuesta'] ?? $proyecto->estado_propuesta;
        $nuevoEstadoProyecto = $validated['estado'] ?? $proyecto->estado;

        if ($nuevoEstadoPropuesta === 'rechazada') {
            $validated['estado'] = 'rechazada';
            $nuevoEstadoProyecto = 'rechazada';
        } elseif ($nuevoEstadoPropuesta === 'aceptada' && $proyecto->estado === 'propuesta') {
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
}