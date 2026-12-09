<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Proyecto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'datos' => Cliente::all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'usuario_id' => ['nullable', 'string'],
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'empresa' => ['nullable', 'string', 'max:150'],
            'rfc' => ['nullable', 'string', 'max:20'],
            'proyectos_asignados' => ['nullable', 'array'],
            'estado' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['proyectos_asignados'] = $validated['proyectos_asignados'] ?? [];
        $validated['solicitudes_cambio'] = [];
        $validated['estado'] = $validated['estado'] ?? 'activo';

        $cliente = Cliente::create($validated);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Cliente registrado correctamente',
            'datos' => $cliente,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $cliente = Cliente::find($id);

        if (! $cliente) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Cliente no encontrado',
            ], 404);
        }

        $proyectos = Proyecto::where('cliente_id', $id)
            ->orWhere('cliente_id', $cliente->usuario_id)
            ->get();

        return response()->json([
            'estado' => true,
            'datos' => [
                'cliente' => $cliente,
                'proyectos' => $proyectos,
            ],
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $cliente = Cliente::find($id);

        if (! $cliente) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Cliente no encontrado',
            ], 404);
        }

        $validated = $request->validate([
            'usuario_id' => ['nullable', 'string'],
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'correo' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'empresa' => ['nullable', 'string', 'max:150'],
            'rfc' => ['nullable', 'string', 'max:20'],
            'proyectos_asignados' => ['nullable', 'array'],
            'estado' => ['nullable', 'string', 'max:50'],
        ]);

        if ($request->filled('solicitud_cambio')) {
            $solicitudData = $request->validate([
                'solicitud_cambio.proyecto_id' => ['required', 'string'],
                'solicitud_cambio.descripcion' => ['required', 'string', 'max:1000'],
                'solicitud_cambio.impacto_estimado' => ['nullable', 'numeric', 'min:0'],
            ])['solicitud_cambio'];

            $solicitud = [
                'id' => uniqid('sol_', true),
                'proyecto_id' => $solicitudData['proyecto_id'],
                'descripcion' => $solicitudData['descripcion'],
                'impacto_estimado' => (float) ($solicitudData['impacto_estimado'] ?? 0),
                'estado' => 'pendiente_revision',
                'fecha' => now()->toIso8601String(),
            ];

            $solicitudesActuales = $cliente->solicitudes_cambio ?? [];
            $solicitudesActuales[] = $solicitud;
            $validated['solicitudes_cambio'] = $solicitudesActuales;

            $proyecto = Proyecto::find($solicitud['proyecto_id']);
            if ($proyecto) {
                $solProyecto = $proyecto->solicitudes_cambio ?? [];
                $solProyecto[] = $solicitud;
                $proyecto->update(['solicitudes_cambio' => $solProyecto]);
            }
        }

        $cliente->update($validated);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Cliente actualizado correctamente',
            'datos' => $cliente,
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $cliente = Cliente::find($id);

        if (! $cliente) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Cliente no encontrado',
            ], 404);
        }

        $cliente->delete();

        return response()->json([
            'estado' => true,
            'mensaje' => 'Cliente eliminado correctamente',
        ]);
    }
}