<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Costo;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectFinance;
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

        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $paginador = $query->paginate($perPage, ['*'], 'page', $page);
        return response()->json([
            'estado' => true,
            'datos' => $paginador->items(),
            'paginacion' => [
                'page' => $paginador->currentPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
                'last_page' => $paginador->lastPage(),
            ],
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
        ProjectFinance::recalculate($proyecto);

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

        ProjectFinance::recalculate($proyecto);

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
        ProjectFinance::recalculate($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Costo eliminado correctamente',
        ]);
    }

}