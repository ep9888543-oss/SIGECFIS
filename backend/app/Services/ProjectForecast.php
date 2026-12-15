<?php

namespace App\Services;

class ProjectForecast
{
    public static function calculate(
        string $estado,
        float $presupuesto,
        float $costos,
        int $diasTranscurridos,
        ?int $duracionDias,
    ): array {
        if ($estado === 'finalizado' || $estado === 'rechazada' || $diasTranscurridos <= 0 || ! $duracionDias || $duracionDias <= 0) {
            return [
                'disponible' => false,
                'costo_proyectado' => null,
                'margen_proyectado' => null,
                'desviacion' => null,
                'porcentaje_desviacion' => null,
                'alerta' => null,
            ];
        }

        $ritmo = $costos / $diasTranscurridos;
        $costoProyectado = round($ritmo * $duracionDias, 2);
        $desviacion = round($costoProyectado - $presupuesto, 2);
        $porcentajeDesviacion = $presupuesto > 0 ? round(($desviacion / $presupuesto) * 100, 2) : 0;
        $margenProyectado = round($presupuesto - $costoProyectado, 2);
        $alerta = null;

        if ($desviacion > 0) {
            $alerta = [
                'tipo' => 'proyeccion_sobrecosto',
                'mensaje' => 'A este ritmo cerrará en ' . self::money($costoProyectado)
                    . ' contra ' . self::money($presupuesto) . ' presupuestados',
                'desviacion' => $desviacion,
                'porcentaje_desviacion' => $porcentajeDesviacion,
                'gravedad' => ProjectFinance::severityForOverrun($desviacion, $presupuesto),
            ];
        }

        return [
            'disponible' => true,
            'costo_proyectado' => $costoProyectado,
            'margen_proyectado' => $margenProyectado,
            'desviacion' => $desviacion,
            'porcentaje_desviacion' => $porcentajeDesviacion,
            'alerta' => $alerta,
        ];
    }

    private static function money(float $amount): string
    {
        return '$' . number_format($amount, 2, '.', ',');
    }
}
