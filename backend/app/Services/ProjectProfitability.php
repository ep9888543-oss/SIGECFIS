<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Proyecto;
use Illuminate\Support\Collection;

class ProjectProfitability
{
    public static function calculate(Collection $proyectos, ?Collection $clientes = null): array
    {
        $clientes ??= Cliente::all();
        $clientes = $clientes->keyBy(fn (Cliente $cliente) => (string) $cliente->getKey());
        $porCliente = [];

        foreach ($proyectos as $proyecto) {
            $clienteId = (string) ($proyecto->cliente_id ?? '');
            $cliente = $clientes->get($clienteId)
                ?? $clientes->first(fn (Cliente $item) => (string) $item->usuario_id === $clienteId);
            $nombre = $cliente?->empresa ?: ($cliente?->nombre ?: 'Cliente sin perfil');
            $grupo = $porCliente[$clienteId] ?? [
                'cliente_id' => $clienteId,
                'nombre' => $nombre,
                'ingresos_cobrados' => 0.0,
                'costos' => 0.0,
                'margen' => 0.0,
            ];

            $grupo['ingresos_cobrados'] += (float) ($proyecto->total_pagado ?? 0);
            $grupo['costos'] += (float) ($proyecto->costos_totales ?? 0);
            $grupo['margen'] = round($grupo['ingresos_cobrados'] - $grupo['costos'], 2);
            $porCliente[$clienteId] = $grupo;
        }

        return collect($porCliente)
            ->map(function (array $grupo): array {
                $grupo['ingresos_cobrados'] = round($grupo['ingresos_cobrados'], 2);
                $grupo['costos'] = round($grupo['costos'], 2);
                $grupo['margen_porcentaje'] = $grupo['ingresos_cobrados'] > 0
                    ? round(($grupo['margen'] / $grupo['ingresos_cobrados']) * 100, 2)
                    : 0;

                return $grupo;
            })
            ->sortBy('margen')
            ->values()
            ->all();
    }
}
