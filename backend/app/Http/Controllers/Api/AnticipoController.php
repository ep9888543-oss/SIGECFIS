<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anticipo;
use App\Models\Proyecto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnticipoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Anticipo::query();

        if ($request->filled('proyecto_id')) {
            $query->where('proyecto_id', $request->input('proyecto_id'));
        }

        return response()->json([
            'estado' => true,
            'datos' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'proyecto_id' => ['required', 'string'],
            'cliente_id' => ['nullable', 'string'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'metodo_pago' => ['nullable', 'string', 'max:50'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'fecha' => ['nullable', 'date'],
        ]);

        $proyecto = Proyecto::find($validated['proyecto_id']);
        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'El proyecto indicado no existe',
            ], 404);
        }

        $validated['cliente_id'] = $validated['cliente_id'] ?? $proyecto->cliente_id;
        $validated['moneda'] = $validated['moneda'] ?? 'MXN';
        $validated['metodo_pago'] = $validated['metodo_pago'] ?? 'transferencia';
        $validated['fecha'] = $validated['fecha'] ?? now()->toDateString();

        $anticipo = Anticipo::create($validated);
        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Anticipo registrado y saldo pendiente recalculado',
            'datos' => $anticipo,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $anticipo = Anticipo::find($id);

        if (! $anticipo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Anticipo no encontrado',
            ], 404);
        }

        return response()->json([
            'estado' => true,
            'datos' => $anticipo,
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $anticipo = Anticipo::find($id);

        if (! $anticipo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Anticipo no encontrado',
            ], 404);
        }

        $validated = $request->validate([
            'monto' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'metodo_pago' => ['nullable', 'string', 'max:50'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'fecha' => ['nullable', 'date'],
        ]);

        $anticipo->update($validated);

        $proyecto = Proyecto::find($anticipo->proyecto_id);
        if ($proyecto) {
            $this->recalcularProyecto($proyecto);
        }

        return response()->json([
            'estado' => true,
            'mensaje' => 'Anticipo actualizado correctamente',
            'datos' => $anticipo,
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $anticipo = Anticipo::find($id);

        if (! $anticipo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Anticipo no encontrado',
            ], 404);
        }

        $proyectoId = $anticipo->proyecto_id;
        $anticipo->delete();

        $proyecto = Proyecto::find($proyectoId);
        if ($proyecto) {
            $this->recalcularProyecto($proyecto);
        }

        return response()->json([
            'estado' => true,
            'mensaje' => 'Anticipo eliminado correctamente',
        ]);
    }

    private function recalcularProyecto(Proyecto $proyecto): void
    {
        $pid = (string) ($proyecto->_id ?? $proyecto->id);
        $anticiposTotales = (float) Anticipo::where('proyecto_id', $pid)->sum('monto');
        $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
        $costos = (float) ($proyecto->costos_totales ?? 0);
        $facturado = (float) ($proyecto->total_facturado ?? 0);
        $pagado = (float) ($proyecto->total_pagado ?? 0);
        $diasTranscurridos = (int) ($proyecto->dias_transcurridos ?? 0);
        $duracionDias = $proyecto->duracion_dias ?? null;

        $basePorCobrar = max($facturado, $presupuesto);
        $saldoPendiente = max(0, round($basePorCobrar - $anticiposTotales - $pagado, 2));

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

        if ($saldoPendiente > 0 && $facturado > ($anticiposTotales + $pagado)) {
            $alertas[] = [
                'tipo' => 'pago_pendiente',
                'mensaje' => 'Existen montos facturados pendientes o atrasados de pago por parte del cliente',
                'saldo_pendiente' => $saldoPendiente,
            ];
        }

        $proyecto->update([
            'anticipos_totales' => round($anticiposTotales, 2),
            'saldo_pendiente' => $saldoPendiente,
            'alertas_riesgo' => $alertas,
        ]);
    }
}