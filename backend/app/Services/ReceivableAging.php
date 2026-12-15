<?php

namespace App\Services;

use Carbon\Carbon;

class ReceivableAging
{
    public static function classify(array $facturas, ?string $hoy = null): array
    {
        $hoy = Carbon::parse($hoy ?? now())->startOfDay();
        $rangos = [
            'al_corriente' => ['monto' => 0.0, 'facturas' => 0],
            '1_30' => ['monto' => 0.0, 'facturas' => 0],
            '31_60' => ['monto' => 0.0, 'facturas' => 0],
            'mas_60' => ['monto' => 0.0, 'facturas' => 0],
        ];

        foreach ($facturas as $factura) {
            if (($factura['estado_pago'] ?? '') === 'pagada') {
                continue;
            }

            $saldo = max(0, (float) ($factura['monto'] ?? 0) - (float) ($factura['monto_pagado'] ?? 0));
            if ($saldo <= 0) {
                continue;
            }

            $vencimiento = Carbon::parse($factura['fecha_vencimiento'])->startOfDay();
            $diasVencido = $hoy->diffInDays($vencimiento, false) * -1;
            $rango = $diasVencido <= 0
                ? 'al_corriente'
                : ($diasVencido <= 30 ? '1_30' : ($diasVencido <= 60 ? '31_60' : 'mas_60'));

            $rangos[$rango]['monto'] = round($rangos[$rango]['monto'] + $saldo, 2);
            $rangos[$rango]['facturas']++;
        }

        return $rangos;
    }
}
