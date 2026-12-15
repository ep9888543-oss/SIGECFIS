<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Proyecto;
use App\Models\Usuario;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectAccessTest extends TestCase
{
    protected function tearDown(): void
    {
        Proyecto::where('nombre', 'like', 'Acceso de prueba%')->delete();
        Usuario::where('correo', 'like', '%access-test@example.com')->delete();
        Cliente::where('correo', 'like', '%access-test@example.com')->delete();
        parent::tearDown();
    }

    public function test_client_cannot_view_another_clients_project_invoice_or_quote(): void
    {
        $clienteUno = Usuario::create([
            'nombre' => 'Cliente Uno', 'correo' => 'cliente1-access-test@example.com',
            'password' => bcrypt('password-segura'), 'rol' => 'cliente', 'activo' => true,
        ]);
        $clienteDos = Usuario::create([
            'nombre' => 'Cliente Dos', 'correo' => 'cliente2-access-test@example.com',
            'password' => bcrypt('password-segura'), 'rol' => 'cliente', 'activo' => true,
        ]);
        Cliente::create(['usuario_id' => (string) $clienteUno->getKey(), 'nombre' => 'Perfil Uno', 'correo' => $clienteUno->correo, 'estado' => 'activo']);
        Cliente::create(['usuario_id' => (string) $clienteDos->getKey(), 'nombre' => 'Perfil Dos', 'correo' => $clienteDos->correo, 'estado' => 'activo']);

        $proyectoAjeno = Proyecto::create([
            'nombre' => 'Acceso de prueba ajeno',
            'cliente_id' => (string) $clienteDos->getKey(),
            'presupuesto_inicial' => 1000,
            'estado' => 'en_ejecucion',
        ]);

        Sanctum::actingAs($clienteUno);

        $this->getJson('/api/proyectos/' . $proyectoAjeno->getKey())->assertForbidden();
        $this->getJson('/api/facturas')->assertOk();
        $this->getJson('/api/cotizaciones')->assertForbidden();
    }

    public function test_manager_only_sees_assigned_projects(): void
    {
        $gestorUno = Usuario::create([
            'nombre' => 'Gestor Uno', 'correo' => 'gestor1-access-test@example.com',
            'password' => bcrypt('password-segura'), 'rol' => 'gestor', 'activo' => true,
        ]);
        $gestorDos = Usuario::create([
            'nombre' => 'Gestor Dos', 'correo' => 'gestor2-access-test@example.com',
            'password' => bcrypt('password-segura'), 'rol' => 'gestor', 'activo' => true,
        ]);
        $asignado = Proyecto::create([
            'nombre' => 'Acceso de prueba asignado',
            'cliente_id' => 'cliente-prueba',
            'gestor_id' => (string) $gestorUno->getKey(),
            'presupuesto_inicial' => 1000,
            'estado' => 'en_ejecucion',
        ]);
        $ajeno = Proyecto::create([
            'nombre' => 'Acceso de prueba ajeno gestor',
            'cliente_id' => 'cliente-prueba',
            'gestor_id' => (string) $gestorDos->getKey(),
            'presupuesto_inicial' => 1000,
            'estado' => 'en_ejecucion',
        ]);

        Sanctum::actingAs($gestorUno);

        $this->getJson('/api/proyectos/' . $asignado->getKey())->assertOk();
        $this->getJson('/api/proyectos/' . $ajeno->getKey())->assertForbidden();
    }
}
