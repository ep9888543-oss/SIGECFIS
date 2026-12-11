<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Costo;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CostoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Costo::query();

        if ($request->filled('proyecto_id')) {
            $query->where('proyecto_id', $request->input('proyecto_id'));
        }

        $projectIds = ProjectAccess::projectIdsFor($request->user());
        if ($projectIds !== null) {
            $query->whereIn('proyecto_id', $projectIds);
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
            'concepto' => ['required', 'string', 'max:200'],
            'tipo' => ['nullable', 'string', 'max:50'],
            'monto' => ['required', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'porcentaje_extra' => ['nullable', 'numeric', 'min:0'],
            'justificacion' => ['nullable', 'string', 'max:1000'],
            'fecha' => ['nullable', 'date'],
        ]);

        $proyecto = Proyecto::find($validated['proyecto_id']);
        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'El proyecto indicado no existe',
            ], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $extra = isset($validated['porcentaje_extra'])
            ? ((float) $validated['monto'] * ((float) $validated['porcentaje_extra'] / 100))
            : 0;

        $validated['monto'] = round((float) $validated['monto'] + $extra, 2);
        $validated['moneda'] = $validated['moneda'] ?? 'MXN';
        $validated['tipo'] = $validated['tipo'] ?? 'operativo';
        $validated['fecha'] = $validated['fecha'] ?? now()->toDateString();

        $costo = Costo::create($validated);
        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Costo registrado y proyecto recalculado',
            'datos' => $costo,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $costo = Costo::find($id);

        if (! $costo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Costo no encontrado',
            ], 404);
        }

        $proyecto = Proyecto::find($costo->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        return response()->json([
            'estado' => true,
            'datos' => $costo,
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $costo = Costo::find($id);

        if (! $costo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Costo no encontrado',
            ], 404);
        }

        $proyecto = Proyecto::find($costo->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $validated = $request->validate([
            'concepto' => ['sometimes', 'required', 'string', 'max:200'],
            'tipo' => ['nullable', 'string', 'max:50'],
            'monto' => ['sometimes', 'required', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'porcentaje_extra' => ['nullable', 'numeric', 'min:0'],
            'justificacion' => ['nullable', 'string', 'max:1000'],
            'fecha' => ['nullable', 'date'],
        ]);

        $costo->update($validated);

        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Costo actualizado correctamente',
            'datos' => $costo,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $costo = Costo::find($id);

        if (! $costo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Costo no encontrado',
            ], 404);
        }

        $proyecto = Proyecto::find($costo->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $costo->delete();
        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Costo eliminado correctamente',
        ]);
    }

    private function recalcularProyecto(Proyecto $proyecto): void
    {
        $costosTotales = (float) Costo::where('proyecto_id', (string) ($proyecto->_id ?? $proyecto->id))->sum('monto');
        $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
        $anticipos = (float) ($proyecto->anticipos_totales ?? 0);
        $facturado = (float) ($proyecto->total_facturado ?? 0);
        $pagado = (float) ($proyecto->total_pagado ?? 0);
        $diasTranscurridos = (int) ($proyecto->dias_transcurridos ?? 0);
        $duracionDias = $proyecto->duracion_dias ?? null;

        $basePorCobrar = max($facturado, $presupuesto);
        $saldoPendiente = max(0, round($basePorCobrar - $anticipos - $pagado, 2));

        $alertas = [];

        if ($costosTotales > $presupuesto) {
            $alertas[] = [
                'tipo' => 'sobrecosto',
                'mensaje' => 'Los costos totales superan el presupuesto inicial',
                'diferencia' => round($costosTotales - $presupuesto, 2),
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

        $proyecto->update([
            'costos_totales' => round($costosTotales, 2),
            'saldo_pendiente' => $saldoPendiente,
            'alertas_riesgo' => $alertas,
        ]);
    }
}