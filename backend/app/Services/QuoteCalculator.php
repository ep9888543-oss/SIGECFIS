<?php

namespace App\Services;

class QuoteCalculator
{
    public const FACTORES_COMPLEJIDAD = [
        'baja' => 1.0,
        'media' => 1.25,
        'alta' => 1.60,
        'critica' => 2.0,
    ];

    public static function calculate(
        float $horas,
        float $tarifa,
        string $complejidad,
        float $incertidumbre,
        float $costosIndirectosPorcentaje,
        float $contingenciaPorcentaje,
        float $margenPorcentaje,
    ): array {
        $horasAjustadas = round($horas * self::FACTORES_COMPLEJIDAD[$complejidad] * $incertidumbre, 2);
        $costoManoObra = round($horasAjustadas * $tarifa, 2);
        $costosIndirectos = round($costoManoObra * ($costosIndirectosPorcentaje / 100), 2);
        $subtotal = round($costoManoObra + $costosIndirectos, 2);
        $contingencia = round($subtotal * ($contingenciaPorcentaje / 100), 2);
        $base = round($subtotal + $contingencia, 2);
        $margen = $margenPorcentaje / 100;
        $precio = $margen >= 1
            ? 0
            : round($base / (1 - $margen), 2);

        return [
            'horas_estimadas' => $horasAjustadas,
            'costo_mano_obra' => $costoManoObra,
            'costos_indirectos' => $costosIndirectos,
            'subtotal' => $subtotal,
            'contingencia' => $contingencia,
            'base' => $base,
            'precio_propuesto' => $precio,
        ];
    }
}
