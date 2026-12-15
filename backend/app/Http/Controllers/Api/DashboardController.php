<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectFinance;
use App\Services\ProjectForecast;
use App\Services\ProjectProfitability;
use App\Services\ReceivableAging;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function resumen(Request $request): JsonResponse
    {
        return response()->json([
            'estado' => true,
            'datos' => $this->summaryFor($request),
        ]);
    }

    public function reportePdf(Request $request)
    {
        $datos = $this->summaryFor($request);
        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view('pdf.reporte-ejecutivo', [
            'datos' => $datos,
            'fecha' => now()->locale('es')->translatedFormat('d \d\e F \d\e Y'),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . Str::slug('reporte-ejecutivo-' . now()->toDateString()) . '.pdf"',
        ]);
    }

    private function summaryFor(Request $request): array
    {
        $query = Proyecto::query();
        $projectIds = ProjectAccess::projectIdsFor($request->user());
        if ($projectIds !== null) {
            $query->whereIn('_id', $projectIds);
        }

        $proyectos = $query->get();
        $margenes = [];
        $proyectosRiesgo = [];
        $proyectosPorEstado = [];
        $proyecciones = [];
        $projectIds = $proyectos->map(fn (Proyecto $proyecto) => (string) $proyecto->getKey())->all();
        $facturas = Factura::whereIn('proyecto_id', $projectIds)->get()->map(fn (Factura $factura) => [
            'estado_pago' => $factura->estado_pago,
            'fecha_vencimiento' => $factura->fecha_vencimiento,
            'monto' => (float) $factura->monto,
            'monto_pagado' => (float) $factura->monto_pagado,
        ])->all();

        foreach ($proyectos as $proyecto) {
            ProjectFinance::recalculate($proyecto);
            $proyecto->refresh();

            $estado = (string) ($proyecto->estado ?? 'propuesta');
            $proyectosPorEstado[$estado] = ($proyectosPorEstado[$estado] ?? 0) + 1;

            $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
            $costos = (float) ($proyecto->costos_totales ?? 0);
            $facturado = (float) ($proyecto->total_facturado ?? 0);
            $margenReal = round($facturado - $costos, 2);
            $proyeccion = ProjectForecast::calculate(
                $estado,
                $presupuesto,
                $costos,
                (int) ($proyecto->dias_transcurridos ?? 0),
                $proyecto->duracion_dias !== null ? (int) $proyecto->duracion_dias : null,
            );
            $cotizacion = Cotizacion::where('proyecto_id', (string) $proyecto->getKey())
                ->orderBy('version', 'desc')
                ->first();

            $margenes[] = [
                'proyecto_id' => (string) $proyecto->getKey(),
                'nombre' => $proyecto->nombre,
                'margen_real' => $margenReal,
                'margen_cotizado' => (float) ($cotizacion->margen_porcentaje ?? 0),
            ];

            if ($proyeccion['disponible']) {
                $proyecciones[] = [
                    'proyecto_id' => (string) $proyecto->getKey(),
                    'nombre' => $proyecto->nombre,
                    ...$proyeccion,
                ];
            }

            $alertas = $proyecto->alertas_riesgo ?? [];
            if ($alertas !== []) {
                $proyectosRiesgo[] = [
                    'proyecto_id' => (string) $proyecto->getKey(),
                    'nombre' => $proyecto->nombre,
                    'gravedad' => ProjectFinance::highestSeverity($alertas),
                    'alertas' => array_values($alertas),
                ];
            }
        }

        $datos = [
            'total_presupuestado' => round((float) $proyectos->sum('presupuesto_inicial'), 2),
            'total_facturado' => round((float) $proyectos->sum('total_facturado'), 2),
            'total_cobrado' => round((float) $proyectos->sum('total_pagado'), 2),
            'total_anticipos' => round((float) $proyectos->sum('anticipos_totales'), 2),
            'saldo_pendiente' => round((float) $proyectos->sum('saldo_pendiente'), 2),
            'costos_totales' => round((float) $proyectos->sum('costos_totales'), 2),
            'margen_real' => round((float) $proyectos->sum('total_facturado') - (float) $proyectos->sum('costos_totales'), 2),
            'margenes_por_proyecto' => $margenes,
            'proyectos_por_estado' => $proyectosPorEstado,
            'proyectos_en_riesgo' => $proyectosRiesgo,
            'proyecciones' => $proyecciones,
            'antiguedad_cxc' => ReceivableAging::classify($facturas),
            'rentabilidad_clientes' => $request->user()->rol === 'admin'
                ? ProjectProfitability::calculate($proyectos)
                : [],
            'proyectos' => $proyectos->map(fn (Proyecto $proyecto) => [
                'id' => (string) $proyecto->getKey(),
                'nombre' => $proyecto->nombre,
                'estado' => $proyecto->estado,
                'presupuesto' => (float) ($proyecto->presupuesto_inicial ?? 0),
                'costos' => (float) ($proyecto->costos_totales ?? 0),
                'facturado' => (float) ($proyecto->total_facturado ?? 0),
                'cobrado' => (float) ($proyecto->total_pagado ?? 0),
                'anticipos' => (float) ($proyecto->anticipos_totales ?? 0),
            ])->values()->all(),
        ];

        return $datos;
    }
}
