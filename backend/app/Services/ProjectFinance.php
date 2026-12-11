<?php

namespace App\Services;

use App\Models\Anticipo;
use App\Models\Costo;
use App\Models\Factura;
use App\Models\Proyecto;

class ProjectFinance
{
    public static function recalculate(Proyecto $proyecto): void
    {
        $projectId = (string) $proyecto->getKey();
        $costos = (float) Costo::where('proyecto_id', $projectId)->sum('monto');
        $anticipos = (float) Anticipo::where('proyecto_id', $projectId)->sum('monto');
        $facturado = (float) Factura::where('proyecto_id', $projectId)->sum('monto');
        $pagado = (float) Factura::where('proyecto_id', $projectId)->sum('monto_pagado');
        $presupuesto = (float) ($proyecto->presupuesto_inicial ?? 0);
        $diasTranscurridos = (int) ($proyecto->dias_transcurridos ?? 0);
        $duracionDias = $proyecto->duracion_dias;
        $saldoPendiente = max(0, round(max($facturado, $presupuesto) - $anticipos - $pagado, 2));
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

        $hayFacturaAtrasada = Factura::where('proyecto_id', $projectId)
            ->where('estado_pago', 'atrasada')
            ->exists();

        if ($saldoPendiente > 0 && ($facturado > ($anticipos + $pagado) || $hayFacturaAtrasada)) {
            $alertas[] = [
                'tipo' => 'pago_pendiente',
                'mensaje' => 'Existen facturas o pagos pendientes o atrasados por parte del cliente',
                'saldo_pendiente' => $saldoPendiente,
            ];
        }

        $proyecto->update([
            'costos_totales' => round($costos, 2),
            'anticipos_totales' => round($anticipos, 2),
            'total_facturado' => round($facturado, 2),
            'total_pagado' => round($pagado, 2),
            'saldo_pendiente' => $saldoPendiente,
            'alertas_riesgo' => $alertas,
        ]);
    }
}