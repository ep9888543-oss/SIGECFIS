<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anticipo;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectFinance;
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
        ProjectAccess::authorize($request->user(), $proyecto);

        $validated['cliente_id'] = $validated['cliente_id'] ?? $proyecto->cliente_id;
        $validated['moneda'] = $validated['moneda'] ?? 'MXN';
        $validated['metodo_pago'] = $validated['metodo_pago'] ?? 'transferencia';
        $validated['fecha'] = $validated['fecha'] ?? now()->toDateString();

        $anticipo = Anticipo::create($validated);
        ProjectFinance::recalculate($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Anticipo registrado y saldo pendiente recalculado',
            'datos' => $anticipo,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $anticipo = Anticipo::find($id);

        if (! $anticipo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Anticipo no encontrado',
            ], 404);
        }

        $proyecto = Proyecto::find($anticipo->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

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

        $proyecto = Proyecto::find($anticipo->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $validated = $request->validate([
            'monto' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'metodo_pago' => ['nullable', 'string', 'max:50'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'fecha' => ['nullable', 'date'],
        ]);

        $anticipo->update($validated);

        ProjectFinance::recalculate($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Anticipo actualizado correctamente',
            'datos' => $anticipo,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $anticipo = Anticipo::find($id);

        if (! $anticipo) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Anticipo no encontrado',
            ], 404);
        }

        $proyecto = Proyecto::find($anticipo->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $anticipo->delete();
        ProjectFinance::recalculate($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Anticipo eliminado correctamente',
        ]);
    }

}