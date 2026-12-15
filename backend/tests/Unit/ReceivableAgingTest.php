<?php

namespace Tests\Unit;

use App\Services\ReceivableAging;
use PHPUnit\Framework\TestCase;

class ReceivableAgingTest extends TestCase
{
    public function test_classifies_invoice_age_at_range_boundaries(): void
    {
        $resultado = ReceivableAging::classify([
            ['monto' => 100, 'monto_pagado' => 0, 'estado_pago' => 'pendiente', 'fecha_vencimiento' => '2026-12-15'],
            ['monto' => 200, 'monto_pagado' => 0, 'estado_pago' => 'atrasada', 'fecha_vencimiento' => '2026-11-15'],
            ['monto' => 300, 'monto_pagado' => 0, 'estado_pago' => 'atrasada', 'fecha_vencimiento' => '2026-11-14'],
            ['monto' => 400, 'monto_pagado' => 0, 'estado_pago' => 'atrasada', 'fecha_vencimiento' => '2026-10-15'],
        ], '2026-12-15');

        $this->assertSame(100.0, $resultado['al_corriente']['monto']);
        $this->assertSame(200.0, $resultado['1_30']['monto']);
        $this->assertSame(300.0, $resultado['31_60']['monto']);
        $this->assertSame(400.0, $resultado['mas_60']['monto']);
    }

    public function test_ignores_paid_and_fully_collected_invoices(): void
    {
        $resultado = ReceivableAging::classify([
            ['monto' => 100, 'monto_pagado' => 100, 'estado_pago' => 'pagada', 'fecha_vencimiento' => '2026-11-01'],
            ['monto' => 100, 'monto_pagado' => 100, 'estado_pago' => 'parcial', 'fecha_vencimiento' => '2026-11-01'],
        ], '2026-12-15');

        $this->assertSame([0.0, 0, 0.0, 0, 0.0, 0, 0.0, 0], [
            $resultado['al_corriente']['monto'],
            $resultado['al_corriente']['facturas'],
            $resultado['1_30']['monto'],
            $resultado['1_30']['facturas'],
            $resultado['31_60']['monto'],
            $resultado['31_60']['facturas'],
            $resultado['mas_60']['monto'],
            $resultado['mas_60']['facturas'],
        ]);
    }
}
