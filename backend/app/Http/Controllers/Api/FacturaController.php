<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectFinance;
use App\Services\ProjectAlertNotifier;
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
        ProjectFinance::recalculate($proyecto);
        if ($factura->estado_pago === 'atrasada') {
            ProjectAlertNotifier::notifyInvoiceOverdue($proyecto, $factura);
        }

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

        $estadoAnterior = $factura->estado_pago;
        $factura->update($validated);

        ProjectFinance::recalculate($proyecto);
        if ($estadoAnterior !== 'atrasada' && $factura->estado_pago === 'atrasada') {
            ProjectAlertNotifier::notifyInvoiceOverdue($proyecto, $factura);
        }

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
        ProjectFinance::recalculate($proyecto);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Factura eliminada correctamente',
        ]);
    }

}