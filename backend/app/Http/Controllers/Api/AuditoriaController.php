<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anticipo;
use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\Costo;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Services\ProjectAccess;
use App\Services\ProjectActivity;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuditoriaController extends Controller
{
    private const TIPOS_VALIDOS = ['cliente', 'proyecto', 'cierre_completo'];

    public function index(Request $request): JsonResponse
    {
        $query = Auditoria::query();

        if ($request->filled('proyecto_id')) {
            $query->where('proyecto_id', $request->input('proyecto_id'));
        }

        if ($request->filled('cliente_id')) {
            $query->where('cliente_id', $request->input('cliente_id'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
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
            'tipo' => ['nullable', 'string', Rule::in(self::TIPOS_VALIDOS)],
            'titulo' => ['nullable', 'string', 'max:200'],
            'resumen' => ['nullable', 'string', 'max:2000'],
            'generar_par_completo' => ['nullable', 'boolean'],
        ]);

        $proyecto = Proyecto::find($validated['proyecto_id']);
        if (! $proyecto) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'El proyecto indicado no existe',
            ], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        if ($proyecto->estado !== 'finalizado') {
            return response()->json(['estado' => false, 'mensaje' => 'Las auditorías finales solo se generan después del cierre formal del proyecto'], 422);
        }

        $pid = (string) ($proyecto->_id ?? $proyecto->id);
        $clienteId = $validated['cliente_id'] ?? $proyecto->cliente_id;
        $reportes = $this->construirReportesFinales($proyecto, $pid);

        // Si se pide generar el par completo (auditoría del cliente + auditoría del proyecto)
        if ($request->boolean('generar_par_completo')) {
            $existentes = Auditoria::where('proyecto_id', $pid)
                ->whereIn('tipo', ['cliente', 'proyecto'])
                ->count();

            if ($existentes > 0) {
                return response()->json([
                    'estado' => false,
                    'mensaje' => 'Este proyecto ya cuenta con auditorías permanentes; el par completo no puede generarse nuevamente',
                ], 422);
            }

            $audCliente = Auditoria::create([
                'proyecto_id' => $pid,
                'cliente_id' => $clienteId,
                'tipo' => 'cliente',
                'titulo' => 'Auditoría Final del Cliente - ' . $proyecto->nombre,
                'resumen' => $validated['resumen'] ?? 'Reporte final de avances, facturación, anticipos y saldo del cliente.',
                'reporte_costos' => $reportes['reporte_costos'],
                'reporte_auditoria' => $reportes['reporte_auditoria'],
                'no_borrable' => true,
                'generada_en' => now()->toIso8601String(),
            ]);

            $audProyecto = Auditoria::create([
                'proyecto_id' => $pid,
                'cliente_id' => $clienteId,
                'tipo' => 'proyecto',
                'titulo' => 'Auditoría Final del Proyecto - ' . $proyecto->nombre,
                'resumen' => $validated['resumen'] ?? 'Reporte final de costos, tiempos, alertas de riesgo y cierre del proyecto.',
                'reporte_costos' => $reportes['reporte_costos'],
                'reporte_auditoria' => $reportes['reporte_auditoria'],
                'no_borrable' => true,
                'generada_en' => now()->toIso8601String(),
            ]);

            $proyecto->update([
                'estado' => 'finalizado',
                'reporte_final' => [
                    'reporte_costos' => $reportes['reporte_costos'],
                    'reporte_auditoria' => $reportes['reporte_auditoria'],
                    'generado_en' => now()->toIso8601String(),
                ],
            ]);

            ProjectActivity::registrar($pid, 'auditorias_generadas', 'Se generaron las 2 auditorías finales permanentes.', $request->user(), [], ['auditoria_cliente_id' => (string) $audCliente->getKey(), 'auditoria_proyecto_id' => (string) $audProyecto->getKey()]);

            return response()->json([
                'estado' => true,
                'mensaje' => 'Se generaron las 2 auditorías permanentes (cliente y proyecto) y los reportes finales',
                'datos' => [$audCliente, $audProyecto],
            ], 201);
        }

        $tipo = $validated['tipo'] ?? 'proyecto';
        $totalActuales = Auditoria::where('proyecto_id', $pid)->count();
        if ($totalActuales >= 2) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'El proyecto ya alcanzó el límite de 2 auditorías permanentes',
            ], 422);
        }

        $auditoria = Auditoria::create([
            'proyecto_id' => $pid,
            'cliente_id' => $clienteId,
            'tipo' => $tipo,
            'titulo' => $validated['titulo'] ?? ('Auditoría (' . $tipo . ') - ' . $proyecto->nombre),
            'resumen' => $validated['resumen'] ?? 'Registro permanente de auditoría.',
            'reporte_costos' => $reportes['reporte_costos'],
            'reporte_auditoria' => $reportes['reporte_auditoria'],
            'no_borrable' => true,
            'generada_en' => now()->toIso8601String(),
        ]);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Auditoría permanente registrada correctamente',
            'datos' => $auditoria,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $auditoria = Auditoria::find($id);

        if (! $auditoria) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Auditoría no encontrada',
            ], 404);
        }

        $proyecto = Proyecto::find($auditoria->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        return response()->json([
            'estado' => true,
            'datos' => $auditoria,
        ]);
    }

    public function pdf(Request $request, string $id)
    {
        $auditoria = Auditoria::find($id);

        if (! $auditoria) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Auditoría no encontrada',
            ], 404);
        }

        $proyecto = Proyecto::find($auditoria->proyecto_id);
        if (! $proyecto) {
            return response()->json(['estado' => false, 'mensaje' => 'Proyecto no encontrado'], 404);
        }
        ProjectAccess::authorize($request->user(), $proyecto);

        $cliente = Cliente::where('usuario_id', (string) $auditoria->cliente_id)->first()
            ?? Cliente::find((string) $auditoria->cliente_id);

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view('pdf.auditoria', compact('auditoria', 'proyecto', 'cliente'))->render(), 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . Str::slug('auditoria-' . $auditoria->titulo) . '.pdf"',
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        return response()->json([
            'estado' => false,
            'mensaje' => 'Las auditorías generadas son permanentes y no pueden modificarse',
        ], 403);
    }

    public function destroy(string $id): JsonResponse
    {
        // Regla del documento: una vez generadas, las auditorías no se pueden borrar
        return response()->json([
            'estado' => false,
            'mensaje' => 'Operación denegada: las auditorías son permanentes y no se pueden borrar',
        ], 403);
    }

    private function construirReportesFinales(Proyecto $proyecto, string $pid): array
    {
        $costos = (float) Costo::where('proyecto_id', $pid)->sum('monto');
        $anticipos = (float) Anticipo::where('proyecto_id', $pid)->sum('monto');
        $facturado = (float) Factura::where('proyecto_id', $pid)->sum('monto');
        $pagado = (float) Factura::where('proyecto_id', $pid)->sum('monto_pagado');
        $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
        $saldoPendiente = (float) ($proyecto->saldo_pendiente ?? 0);

        $reporteCostos = [
            'presupuesto_inicial' => round($presupuesto, 2),
            'costos_totales' => round($costos, 2),
            'variacion_presupuesto' => round($costos - $presupuesto, 2),
            'anticipos_totales' => round($anticipos, 2),
            'total_facturado' => round($facturado, 2),
            'total_pagado' => round($pagado, 2),
            'saldo_pendiente' => round($saldoPendiente, 2),
        ];

        $reporteAuditoria = [
            'proyecto_id' => $pid,
            'nombre_proyecto' => $proyecto->nombre,
            'cliente_id' => $proyecto->cliente_id,
            'estado_propuesta' => $proyecto->estado_propuesta,
            'estado_proyecto' => $proyecto->estado,
            'duracion_dias' => $proyecto->duracion_dias,
            'dias_transcurridos' => $proyecto->dias_transcurridos,
                'total_solicitudes_cambio' => count($proyecto->solicitudes_cambio ?? []),
                'solicitudes_cambio' => $proyecto->solicitudes_cambio ?? [],
                'total_impacto_cambios_aprobados' => round(array_sum(array_map(
                    fn (array $solicitud) => ($solicitud['estado'] ?? null) === 'aprobada'
                        ? (float) ($solicitud['costo_adicional_aprobado'] ?? $solicitud['impacto_estimado'] ?? 0)
                        : 0,
                    $proyecto->solicitudes_cambio ?? [],
                )), 2),
            'total_alertas_riesgo' => count($proyecto->alertas_riesgo ?? []),
            'alertas_riesgo' => $proyecto->alertas_riesgo ?? [],
        ];

        return [
            'reporte_costos' => $reporteCostos,
            'reporte_auditoria' => $reporteAuditoria,
        ];
    }
}