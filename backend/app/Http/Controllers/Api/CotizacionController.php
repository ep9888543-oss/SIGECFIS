<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectActivity;
use App\Services\ProjectFinance;
use App\Services\QuoteCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CotizacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Cotizacion::query();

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
            'horas_estimadas' => ['required', 'numeric', 'min:0.01'],
            'tarifa_hora' => ['required', 'numeric', 'min:0.01'],
            'costos_indirectos_porcentaje' => ['required', 'numeric', 'min:0'],
            'contingencia_porcentaje' => ['required', 'numeric', 'min:0'],
            'margen_porcentaje' => ['required', 'numeric', 'between:0,89.99'],
            'tiempo_estimado_dias' => ['required', 'integer', 'min:1'],
            'complejidad' => ['required', 'string', Rule::in(['baja', 'media', 'alta', 'critica'])],
            'incertidumbre' => ['required', 'numeric', 'min:1'],
            'supuestos' => ['nullable', 'string', 'max:2000'],
            'exclusiones' => ['nullable', 'string', 'max:2000'],
        ]);

        $proyecto = Proyecto::find($validated['proyecto_id']);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'El proyecto indicado no existe'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);
        abort_unless(in_array($request->user()->rol, ['admin', 'gestor'], true), 403);

        $calculo = QuoteCalculator::calculate(
            (float) $validated['horas_estimadas'],
            (float) $validated['tarifa_hora'],
            $validated['complejidad'],
            (float) $validated['incertidumbre'],
            (float) $validated['costos_indirectos_porcentaje'],
            (float) $validated['contingencia_porcentaje'],
            (float) $validated['margen_porcentaje'],
        );
        $precio = $calculo['precio_propuesto'];

        $siguienteVersion = (int) (Cotizacion::where('proyecto_id', (string) $proyecto->getKey())->count() + 1);
        $cotizacion = Cotizacion::create([
            'proyecto_id' => (string) $proyecto->getKey(),
            'cliente_id' => $proyecto->cliente_id,
            'gestor_id' => (string) $request->user()->getKey(),
            'version' => $siguienteVersion,
            'estado' => 'enviada',
            'horas_estimadas' => $calculo['horas_estimadas'],
            'tarifa_hora' => (float) $validated['tarifa_hora'],
            'costo_mano_obra' => $calculo['costo_mano_obra'],
            'costos_indirectos' => $calculo['costos_indirectos'],
            'contingencia' => $calculo['contingencia'],
            'margen_porcentaje' => (float) $validated['margen_porcentaje'],
            'subtotal' => $calculo['subtotal'],
            'precio_propuesto' => $precio,
            'tiempo_estimado_dias' => (int) $validated['tiempo_estimado_dias'],
            'complejidad' => $validated['complejidad'],
            'incertidumbre' => (float) $validated['incertidumbre'],
            'supuestos' => $validated['supuestos'] ?? null,
            'exclusiones' => $validated['exclusiones'] ?? null,
            'fecha_envio' => now()->toIso8601String(),
        ]);

        $anterior = $proyecto->toArray();
        $proyecto->update([
            'cotizacion_id' => (string) $cotizacion->getKey(),
            'presupuesto_inicial' => $precio,
            'duracion_dias' => (int) $validated['tiempo_estimado_dias'],
            'estado_propuesta' => 'propuesta_enviada',
            'estado' => 'propuesta',
        ]);
        ProjectFinance::recalculate($proyecto);
        ProjectActivity::registrar((string) $proyecto->getKey(), 'cotizacion_enviada', 'Se envió la versión ' . $siguienteVersion . ' de la cotización.', $request->user(), $anterior, $proyecto->toArray());

        return response()->json(['estado' => true, 'mensaje' => 'Cotización registrada y enviada', 'datos' => $cotizacion], 201);
    }

    public function decidir(Request $request, string $id): JsonResponse
    {
        $cotizacion = Cotizacion::find($id);
        if (! $cotizacion) {
            return response()->json(['estado' => false, 'mensaje' => 'Cotización no encontrada'], 404);
        }

        $proyecto = Proyecto::find($cotizacion->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);
        abort_unless($request->user()->rol === 'cliente', 403);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['aceptar', 'rechazar'])],
            'motivo_rechazo' => ['nullable', 'required_if:decision,rechazar', 'string', 'max:1000'],
        ]);

        $aceptada = $validated['decision'] === 'aceptar';
        $cotizacion->update([
            'estado' => $aceptada ? 'aceptada' : 'rechazada',
            'motivo_rechazo' => $aceptada ? null : $validated['motivo_rechazo'],
            'fecha_respuesta' => now()->toIso8601String(),
            'respondida_por' => (string) $request->user()->getKey(),
        ]);

        $anterior = $proyecto->toArray();
        $proyecto->update([
            'estado_propuesta' => $aceptada ? 'aceptada' : 'rechazada',
            'estado' => $aceptada ? 'aprobado' : 'rechazada',
            'presupuesto_inicial' => $aceptada ? (float) $cotizacion->precio_propuesto : $proyecto->presupuesto_inicial,
            'duracion_dias' => $aceptada ? (int) $cotizacion->tiempo_estimado_dias : $proyecto->duracion_dias,
            'motivo_rechazo' => $aceptada ? null : $validated['motivo_rechazo'],
        ]);
        ProjectFinance::recalculate($proyecto);
        ProjectActivity::registrar((string) $proyecto->getKey(), 'cotizacion_' . ($aceptada ? 'aceptada' : 'rechazada'), 'El cliente ' . ($aceptada ? 'aceptó' : 'rechazó') . ' la cotización.', $request->user(), $anterior, $proyecto->toArray());

        return response()->json(['estado' => true, 'mensaje' => $aceptada ? 'Cotización aceptada' : 'Cotización rechazada', 'datos' => $cotizacion]);
    }
}
