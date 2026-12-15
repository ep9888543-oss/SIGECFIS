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

        return response()->json(['estado' => true, 'datos' => $query->get()]);
    }
}
