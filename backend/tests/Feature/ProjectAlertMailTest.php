<?php

namespace Tests\Feature;

use App\Mail\ProjectAlertMail;
use App\Models\Costo;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\ProjectFinance;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectAlertMailTest extends TestCase
{
    protected function tearDown(): void
    {
        Proyecto::where('nombre', 'like', 'Alerta correo prueba%')->delete();
        Usuario::where('correo', 'like', '%alert-mail-test@example.com')->delete();
        Costo::where('concepto', 'Alerta correo prueba')->delete();
        Factura::where('folio', 'like', 'ALERTA-MAIL-%')->delete();
        parent::tearDown();
    }

    public function test_new_high_finance_alert_is_sent_once_per_day(): void
    {
        Mail::fake();
        $admin = $this->createUser('admin', 'admin-alert-mail-test@example.com');
        $gestor = $this->createUser('gestor', 'gestor-alert-mail-test@example.com');
        $proyecto = Proyecto::create([
            'nombre' => 'Alerta correo prueba sobrecosto',
            'cliente_id' => 'cliente-prueba',
            'gestor_id' => (string) $gestor->getKey(),
            'presupuesto_inicial' => 1000,
            'estado' => 'en_ejecucion',
        ]);
        Costo::create([
            'proyecto_id' => (string) $proyecto->getKey(),
            'concepto' => 'Alerta correo prueba',
            'tipo' => 'operativo',
            'monto' => 1400,
            'moneda' => 'MXN',
        ]);

        ProjectFinance::recalculate($proyecto);
        ProjectFinance::recalculate($proyecto);

        Mail::assertSent(ProjectAlertMail::class, 1);
        Mail::assertSent(ProjectAlertMail::class, function (ProjectAlertMail $mail) use ($admin, $gestor): bool {
            return $mail->hasTo($admin->correo) && $mail->hasTo($gestor->correo);
        });
    }

    public function test_invoice_that_becomes_overdue_sends_alert(): void
    {
        Mail::fake();
        $admin = $this->createUser('admin', 'admin2-alert-mail-test@example.com');
        $gestor = $this->createUser('gestor', 'gestor2-alert-mail-test@example.com');
        $proyecto = Proyecto::create([
            'nombre' => 'Alerta correo prueba factura',
            'cliente_id' => 'cliente-prueba',
            'gestor_id' => (string) $gestor->getKey(),
            'presupuesto_inicial' => 1000,
            'estado' => 'en_ejecucion',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/facturas', [
            'proyecto_id' => (string) $proyecto->getKey(),
            'folio' => 'ALERTA-MAIL-001',
            'monto' => 500,
            'monto_pagado' => 0,
            'estado_pago' => 'atrasada',
            'fecha_vencimiento' => now()->subDays(10)->toDateString(),
        ])->assertCreated();

        $invoiceAlerts = Mail::sent(ProjectAlertMail::class)
            ->filter(fn (ProjectAlertMail $mail) => $mail->alertType === 'factura_atrasada');
        $this->assertCount(1, $invoiceAlerts);
    }

    private function createUser(string $rol, string $correo): Usuario
    {
        return Usuario::create([
            'nombre' => ucfirst($rol) . ' prueba',
            'correo' => $correo,
            'password' => bcrypt('password-segura'),
            'rol' => $rol,
            'activo' => true,
        ]);
    }
}
