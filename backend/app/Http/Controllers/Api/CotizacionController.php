<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectActivity;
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

        return response()->json(['estado' => true, 'datos' => $query->get()]);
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

        $factores = ['baja' => 1, 'media' => 1.25, 'alta' => 1.60, 'critica' => 2];
        $horasEstimadas = (float) $validated['horas_estimadas'] * $factores[$validated['complejidad']] * (float) $validated['incertidumbre'];
        $costoManoObra = round($horasEstimadas * (float) $validated['tarifa_hora'], 2);
        $costosIndirectos = round($costoManoObra * ((float) $validated['costos_indirectos_porcentaje'] / 100), 2);
        $subtotal = round($costoManoObra + $costosIndirectos, 2);
        $contingencia = round($subtotal * ((float) $validated['contingencia_porcentaje'] / 100), 2);
        $base = $subtotal + $contingencia;
        $margen = (float) $validated['margen_porcentaje'] / 100;
        $precio = round($base / (1 - $margen), 2);

        $siguienteVersion = (int) (Cotizacion::where('proyecto_id', (string) $proyecto->getKey())->count() + 1);
        $cotizacion = Cotizacion::create([
            'proyecto_id' => (string) $proyecto->getKey(),
            'cliente_id' => $proyecto->cliente_id,
            'gestor_id' => (string) $request->user()->getKey(),
            'version' => $siguienteVersion,
            'estado' => 'enviada',
            'horas_estimadas' => round($horasEstimadas, 2),
            'tarifa_hora' => (float) $validated['tarifa_hora'],
            'costo_mano_obra' => $costoManoObra,
            'costos_indirectos' => $costosIndirectos,
            'contingencia' => $contingencia,
            'margen_porcentaje' => (float) $validated['margen_porcentaje'],
            'subtotal' => $subtotal,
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
        ProjectActivity::registrar((string) $proyecto->getKey(), 'cotizacion_' . ($aceptada ? 'aceptada' : 'rechazada'), 'El cliente ' . ($aceptada ? 'aceptó' : 'rechazó') . ' la cotización.', $request->user(), $anterior, $proyecto->toArray());

        return response()->json(['estado' => true, 'mensaje' => $aceptada ? 'Cotización aceptada' : 'Cotización rechazada', 'datos' => $cotizacion]);
    }
}
