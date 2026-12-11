<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $correo = env('SIGECFIS_ADMIN_EMAIL');
        $password = env('SIGECFIS_ADMIN_PASSWORD');

        if (! $correo || ! $password) {
            throw new RuntimeException('Configura SIGECFIS_ADMIN_EMAIL y SIGECFIS_ADMIN_PASSWORD antes de crear el administrador.');
        }

        Usuario::firstOrCreate(
            ['correo' => $correo],
            [
                'nombre' => env('SIGECFIS_ADMIN_NAME', 'Administrador'),
                'password' => Hash::make($password),
                'rol' => 'admin',
                'permisos' => ['gestionar_usuarios', 'asignar_roles', 'modificar_permisos', 'ver_todo'],
                'activo' => true,
            ],
        );
    }
}