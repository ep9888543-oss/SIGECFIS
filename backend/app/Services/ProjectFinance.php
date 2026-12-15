<?php

namespace App\Services;

use App\Models\Anticipo;
use App\Models\Costo;
use App\Models\Factura;
use App\Models\Proyecto;
use Carbon\Carbon;

class ProjectFinance
{
    public const SEVERIDAD = [
        'alta' => 3,
        'media' => 2,
        'baja' => 1,
    ];

    public static function recalculate(Proyecto $proyecto): void
    {
        $alertasAnteriores = $proyecto->alertas_riesgo ?? [];
        $projectId = (string) $proyecto->getKey();
        $costos = (float) Costo::where('proyecto_id', $projectId)->sum('monto');
        $anticipos = (float) Anticipo::where('proyecto_id', $projectId)->sum('monto');
        $facturado = (float) Factura::where('proyecto_id', $projectId)->sum('monto');
        $pagado = (float) Factura::where('proyecto_id', $projectId)->sum('monto_pagado');
        $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
        $diasTranscurridos = (int) ($proyecto->dias_transcurridos ?? 0);
        $duracionDias = $proyecto->duracion_dias !== null ? (int) $proyecto->duracion_dias : null;
        $hoy = Carbon::today()->toDateString();
        $facturas = Factura::where('proyecto_id', $projectId)->get()->map(fn (Factura $factura) => [
            'estado_pago' => $factura->estado_pago,
            'fecha_vencimiento' => $factura->fecha_vencimiento,
            'monto_pagado' => (float) $factura->monto_pagado,
        ])->all();
        $calculo = self::calculate($presupuesto, $costos, $anticipos, $facturado, $pagado, $diasTranscurridos, $duracionDias, $facturas, $hoy);
        $proyeccion = ProjectForecast::calculate($proyecto->estado, $presupuesto, $costos, $diasTranscurridos, $duracionDias);
        if ($proyeccion['alerta']) {
            $calculo['alertas'][] = $proyeccion['alerta'];
        }

        $proyecto->update([
            'costos_totales' => round($costos, 2),
            'anticipos_totales' => round($anticipos, 2),
            'total_facturado' => round($facturado, 2),
            'total_pagado' => round($pagado, 2),
            'saldo_pendiente' => $calculo['saldo_pendiente'],
            'alertas_riesgo' => $calculo['alertas'],
        ]);
        ProjectAlertNotifier::notifyFinanceAlerts($proyecto, $alertasAnteriores, $calculo['alertas']);
    }

    public static function calculate(
        float $presupuesto,
        float $costos,
        float $anticipos,
        float $facturado,
        float $pagado,
        int $diasTranscurridos,
        ?int $duracionDias,
        array $facturas = [],
        ?string $hoy = null,
    ): array {
        $saldoPendiente = max(0, round(max($facturado, $presupuesto) - $anticipos - $pagado, 2));
        $alertas = [];

        if ($costos > $presupuesto) {
            $alertas[] = [
                'tipo' => 'sobrecosto',
                'mensaje' => 'Costos exceden el presupuesto en ' . self::money($costos - $presupuesto),
                'diferencia' => round($costos - $presupuesto, 2),
                'gravedad' => self::severityForOverrun($costos - $presupuesto, $presupuesto),
            ];
        }

        if ($duracionDias !== null && $diasTranscurridos > $duracionDias) {
            $alertas[] = [
                'tipo' => 'retraso',
                'mensaje' => 'El proyecto supera la duración planificada por ' . ($diasTranscurridos - $duracionDias) . ' días',
                'dias_excedidos' => $diasTranscurridos - $duracionDias,
                'gravedad' => ($diasTranscurridos - $duracionDias) >= 30 ? 'alta' : 'media',
            ];
        }

        $hoy = $hoy ?? Carbon::today()->toDateString();
        $hayFacturaAtrasada = false;
        foreach ($facturas as $factura) {
            $estado = $factura['estado_pago'] ?? null;
            $vencimiento = $factura['fecha_vencimiento'] ?? null;
            if ($estado === 'atrasada' || (
                $estado !== 'pagada'
                && $vencimiento
                && substr((string) $vencimiento, 0, 10) < $hoy
            )) {
                $hayFacturaAtrasada = true;
                break;
            }
        }

        if ($saldoPendiente > 0 && ($facturado > ($anticipos + $pagado) || $hayFacturaAtrasada)) {
            $alertas[] = [
                'tipo' => 'pago_pendiente',
                'mensaje' => 'Saldo pendiente ' . self::money($saldoPendiente) . ($hayFacturaAtrasada ? ' · factura vencida' : ''),
                'saldo_pendiente' => $saldoPendiente,
                'gravedad' => $hayFacturaAtrasada ? 'alta' : 'media',
            ];
        }

        return ['saldo_pendiente' => $saldoPendiente, 'alertas' => $alertas];
    }

    public static function severityForOverrun(float $diferencia, float $presupuesto): string
    {
        if ($presupuesto <= 0) {
            return $diferencia > 0 ? 'alta' : 'baja';
        }

        $porcentaje = ($diferencia / $presupuesto) * 100;

        return $porcentaje >= 20 ? 'alta' : ($porcentaje >= 5 ? 'media' : 'baja');
    }

    public static function highestSeverity(array $alertas): string
    {
        $mayor = 'baja';
        foreach ($alertas as $alerta) {
            $gravedad = $alerta['gravedad'] ?? 'baja';
            if ((self::SEVERIDAD[$gravedad] ?? 0) > (self::SEVERIDAD[$mayor] ?? 0)) {
                $mayor = $gravedad;
            }
        }

        return $mayor;
    }

    private static function money(float $amount): string
    {
        return '$' . number_format($amount, 2, '.', ',');
    }
}