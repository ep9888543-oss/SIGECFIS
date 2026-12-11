<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_login_requires_an_email_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo', 'password']);
    }

    public function test_private_api_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/proyectos')->assertUnauthorized();
    }

    public function test_non_admin_cannot_create_users(): void
    {
        Sanctum::actingAs(new Usuario(['rol' => 'gestor']));

        $this->postJson('/api/usuarios', [
            'nombre' => 'Nuevo usuario',
            'correo' => 'nuevo@example.com',
            'password' => 'password-segura',
            'rol' => 'cliente',
        ])->assertForbidden();
    }

    public function test_manager_cannot_view_or_generate_audits(): void
    {
        Sanctum::actingAs(new Usuario(['rol' => 'gestor']));

        $this->getJson('/api/auditorias')->assertForbidden();
        $this->postJson('/api/auditorias', [])->assertForbidden();
    }

    public function test_client_can_reach_audit_creation_validation(): void
    {
        Sanctum::actingAs(new Usuario(['rol' => 'cliente']));

        $this->postJson('/api/auditorias', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['proyecto_id']);
    }
}