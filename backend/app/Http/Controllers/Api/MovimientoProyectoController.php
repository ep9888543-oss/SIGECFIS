<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoProyecto;
use App\Services\ProjectAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MovimientoProyectoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = MovimientoProyecto::query()->orderBy('fecha', 'desc');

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
}
