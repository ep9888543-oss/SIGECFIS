<?php

namespace Tests\Unit;

use App\Services\ProjectForecast;
use PHPUnit\Framework\TestCase;

class ProjectForecastTest extends TestCase
{
    public function test_projects_on_track_do_not_raise_projection_alert(): void
    {
        $resultado = ProjectForecast::calculate('en_ejecucion', 480000, 220000, 45, 90);

        $this->assertTrue($resultado['disponible']);
        $this->assertSame(440000.0, $resultado['costo_proyectado']);
        $this->assertSame(40000.0, $resultado['margen_proyectado']);
        $this->assertNull($resultado['alerta']);
    }

    public function test_project_with_projected_overrun_raises_alert(): void
    {
        $resultado = ProjectForecast::calculate('en_ejecucion', 480000, 270000, 45, 90);

        $this->assertSame(540000.0, $resultado['costo_proyectado']);
        $this->assertSame(60000.0, $resultado['desviacion']);
        $this->assertSame('media', $resultado['alerta']['gravedad']);
        $this->assertSame('proyeccion_sobrecosto', $resultado['alerta']['tipo']);
    }

    public function test_project_without_elapsed_days_is_not_projected(): void
    {
        $resultado = ProjectForecast::calculate('en_ejecucion', 480000, 1000, 0, 90);

        $this->assertFalse($resultado['disponible']);
        $this->assertNull($resultado['costo_proyectado']);
        $this->assertNull($resultado['alerta']);
    }

    public function test_closed_project_is_not_projected(): void
    {
        $resultado = ProjectForecast::calculate('finalizado', 480000, 420000, 80, 90);

        $this->assertFalse($resultado['disponible']);
        $this->assertNull($resultado['alerta']);
    }
}
