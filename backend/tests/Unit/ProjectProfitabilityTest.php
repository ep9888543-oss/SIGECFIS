<?php

namespace Tests\Unit;

use App\Models\Cliente;
use App\Models\Proyecto;
use App\Services\ProjectProfitability;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class ProjectProfitabilityTest extends TestCase
{
    public function test_orders_clients_from_lowest_to_highest_margin(): void
    {
        $clienteUno = new Cliente(['empresa' => 'Cliente A']);
        $clienteUno->_id = 'cliente-a';
        $clienteDos = new Cliente(['empresa' => 'Cliente B']);
        $clienteDos->_id = 'cliente-b';

        $proyectoUno = new Proyecto([
            'cliente_id' => 'cliente-a',
            'total_pagado' => 100,
            'costos_totales' => 150,
        ]);
        $proyectoDos = new Proyecto([
            'cliente_id' => 'cliente-b',
            'total_pagado' => 300,
            'costos_totales' => 100,
        ]);

        $resultado = ProjectProfitability::calculate(
            new Collection([$proyectoUno, $proyectoDos]),
            new Collection([$clienteUno, $clienteDos]),
        );

        $this->assertSame('Cliente A', $resultado[0]['nombre']);
        $this->assertSame(-50.0, $resultado[0]['margen']);
        $this->assertSame('Cliente B', $resultado[1]['nombre']);
        $this->assertSame(200.0, $resultado[1]['margen']);
    }
}
