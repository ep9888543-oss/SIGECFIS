<?php

namespace Tests\Unit;

use App\Services\QuoteCalculator;
use PHPUnit\Framework\TestCase;

class QuoteCalculatorTest extends TestCase
{
    public function test_calculates_quote_with_indirects_contingency_and_margin(): void
    {
        $resultado = QuoteCalculator::calculate(100, 500, 'media', 1.2, 10, 5, 20);

        $this->assertSame(150.0, $resultado['horas_estimadas']);
        $this->assertSame(75000.0, $resultado['costo_mano_obra']);
        $this->assertSame(7500.0, $resultado['costos_indirectos']);
        $this->assertSame(82500.0, $resultado['subtotal']);
        $this->assertSame(4125.0, $resultado['contingencia']);
        $this->assertSame(86625.0, $resultado['base']);
        $this->assertSame(108281.25, $resultado['precio_propuesto']);
    }

    public function test_margin_zero_and_critical_complexity(): void
    {
        $resultado = QuoteCalculator::calculate(10, 100, 'critica', 1, 0, 0, 0);

        $this->assertSame(20.0, $resultado['horas_estimadas']);
        $this->assertSame(2000.0, $resultado['precio_propuesto']);
    }
}
