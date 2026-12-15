<?php

namespace Tests\Unit;

use App\Services\ProjectFinance;
use PHPUnit\Framework\TestCase;

class ProjectFinanceTest extends TestCase
{
    public function test_detects_overcost_delay_and_pending_payment(): void
    {
        $resultado = ProjectFinance::calculate(
            100000,
            120000,
            20000,
            60000,
            15000,
            70,
            60,
            [['estado_pago' => 'atrasada', 'fecha_vencimiento' => '2026-01-01', 'monto_pagado' => 10000]],
            '2026-12-14',
        );

        $tipos = array_column($resultado['alertas'], 'tipo');
        $this->assertSame(65000.0, $resultado['saldo_pendiente']);
        $this->assertContains('sobrecosto', $tipos);
        $this->assertContains('retraso', $tipos);
        $this->assertContains('pago_pendiente', $tipos);
    }

    public function test_does_not_raise_alerts_when_project_is_healthy(): void
    {
        $resultado = ProjectFinance::calculate(
            100000,
            80000,
            25000,
            60000,
            60000,
            40,
            60,
            [['estado_pago' => 'pagada', 'fecha_vencimiento' => '2026-12-20', 'monto_pagado' => 60000]],
            '2026-12-14',
        );

        $this->assertSame(15000.0, $resultado['saldo_pendiente']);
        $this->assertSame([], $resultado['alertas']);
    }

    public function test_overdue_invoice_and_partial_payment_keep_pending_balance(): void
    {
        $resultado = ProjectFinance::calculate(
            100000,
            50000,
            10000,
            50000,
            20000,
            30,
            60,
            [['estado_pago' => 'pendiente', 'fecha_vencimiento' => '2026-12-01', 'monto_pagado' => 20000]],
            '2026-12-14',
        );

        $tipos = array_column($resultado['alertas'], 'tipo');
        $this->assertSame(70000.0, $resultado['saldo_pendiente']);
        $this->assertContains('pago_pendiente', $tipos);
    }
}
