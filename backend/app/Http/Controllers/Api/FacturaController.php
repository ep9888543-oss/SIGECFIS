<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FacturaController extends Controller
{
    private const ESTADOS_PAGO = ['pendiente', 'parcial', 'pagada', 'atrasada'];

    public function index(Request $request): JsonResponse
    {
        $query = Factura::query();

        if ($request->filled('proyecto_id')) {
            $query->where('proyecto_id', $request->input('proyecto_id'));
        }

        if ($request->filled('estado_pago')) {
            $query->where('estado_pago', $request->input('estado_pago'));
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
            'cliente_id' => ['nullable', 'string'],
            'folio' => ['required', 'string', 'max:60'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'monto_pagado' => ['nullable', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'estado_pago' => ['nullable', 'string', Rule::in(self::ESTADOS_PAGO)],
            'fecha_emision' => ['nullable', 'date'],
            'fecha_vencimiento' => ['nullable', 'date'],
        ]);

        $proyecto = Proyecto::find($validated['proyecto_id']);
        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'El proyecto indicado no existe',
            ], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $monto = (float) $validated['monto'];
        $montoPagado = (float) ($validated['monto_pagado'] ?? 0);

        $validated['cliente_id'] = $validated['cliente_id'] ?? $proyecto->cliente_id;
        $validated['monto_pagado'] = $montoPagado;
        $validated['moneda'] = $validated['moneda'] ?? 'MXN';
        $validated['fecha_emision'] = $validated['fecha_emision'] ?? now()->toDateString();

        if (! isset($validated['estado_pago'])) {
            if ($montoPagado >= $monto) {
                $validated['estado_pago'] = 'pagada';
            } elseif ($montoPagado > 0) {
                $validated['estado_pago'] = 'parcial';
            } else {
                $validated['estado_pago'] = 'pendiente';
            }
        }

        $factura = Factura::create($validated);
        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Factura registrada y finanzas del proyecto actualizadas',
            'datos' => $factura,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $factura = Factura::find($id);

        if (! $factura) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Factura no encontrada',
            ], 404);
        }

        $proyecto = Proyecto::find($factura->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        return response()->json([
            'estado' => true,
            'datos' => $factura,
        ]);
    }

    public function pdf(Request $request, string $id)
    {
        $factura = Factura::find($id);

        if (! $factura) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Factura no encontrada',
            ], 404);
        }

        $proyecto = Proyecto::find($factura->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $cliente = Cliente::where('usuario_id', (string) $factura->cliente_id)->first()
            ?? Cliente::find((string) $factura->cliente_id);

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view('pdf.factura', compact('factura', 'proyecto', 'cliente'))->render(), 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . Str::slug('factura-' . $factura->folio) . '.pdf"',
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $factura = Factura::find($id);

        if (! $factura) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Factura no encontrada',
            ], 404);
        }

        $proyecto = Proyecto::find($factura->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $validated = $request->validate([
            'folio' => ['sometimes', 'required', 'string', 'max:60'],
            'monto' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'monto_pagado' => ['nullable', 'numeric', 'min:0'],
            'moneda' => ['nullable', 'string', 'max:10'],
            'estado_pago' => ['nullable', 'string', Rule::in(self::ESTADOS_PAGO)],
            'fecha_emision' => ['nullable', 'date'],
            'fecha_vencimiento' => ['nullable', 'date'],
        ]);

        $montoFinal = (float) ($validated['monto'] ?? $factura->monto);
        $pagadoFinal = (float) ($validated['monto_pagado'] ?? $factura->monto_pagado);

        if (! isset($validated['estado_pago'])) {
            if ($pagadoFinal >= $montoFinal) {
                $validated['estado_pago'] = 'pagada';
            } elseif ($pagadoFinal > 0) {
                $validated['estado_pago'] = 'parcial';
            } else {
                $validated['estado_pago'] = 'pendiente';
            }
        }

        $factura->update($validated);

        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Factura actualizada correctamente',
            'datos' => $factura,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $factura = Factura::find($id);

        if (! $factura) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Factura no encontrada',
            ], 404);
        }

        $proyecto = Proyecto::find($factura->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $factura->delete();
        $this->recalcularProyecto($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Factura eliminada correctamente',
        ]);
    }

    private function recalcularProyecto(Proyecto $proyecto): void
    {
        $pid = (string) ($proyecto->_id ?? $proyecto->id);
        $totalFacturado = (float) Factura::where('proyecto_id', $pid)->sum('monto');
        $totalPagado = (float) Factura::where('proyecto_id', $pid)->sum('monto_pagado');
        $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
        $costos = (float) ($proyecto->costos_totales ?? 0);
        $anticipos = (float) ($proyecto->anticipos_totales ?? 0);
        $diasTranscurridos = (int) ($proyecto->dias_transcurridos ?? 0);
        $duracionDias = $proyecto->duracion_dias ?? null;

        $basePorCobrar = max($totalFacturado, $presupuesto);
        $saldoPendiente = max(0, round($basePorCobrar - $anticipos - $totalPagado, 2));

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

        $hayAtrasadas = Factura::where('proyecto_id', $pid)->where('estado_pago', 'atrasada')->exists();
        if ($saldoPendiente > 0 && ($totalFacturado > ($anticipos + $totalPagado) || $hayAtrasadas)) {
            $alertas[] = [
                'tipo' => 'pago_pendiente',
                'mensaje' => 'Existen facturas o pagos pendientes o atrasados por parte del cliente',
                'saldo_pendiente' => $saldoPendiente,
            ];
        }

        $proyecto->update([
            'total_facturado' => round($totalFacturado, 2),
            'total_pagado' => round($totalPagado, 2),
            'saldo_pendiente' => $saldoPendiente,
            'alertas_riesgo' => $alertas,
        ]);
    }
}