<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Proyecto;
use App\Models\Usuario;

class ProjectAccess
{
    public static function projectIdsFor(Usuario $usuario): ?array
    {
        if ($usuario->rol === 'admin') {
            return null;
        }

        if ($usuario->rol === 'gestor') {
            return Proyecto::where('gestor_id', (string) $usuario->getKey())
                ->get()
                ->map(fn (Proyecto $proyecto) => (string) $proyecto->getKey())
                ->all();
        }

        if ($usuario->rol === 'cliente') {
            $usuarioId = (string) $usuario->getKey();
            $cliente = Cliente::where('usuario_id', $usuarioId)->first();
            $clienteIds = array_values(array_filter([
                $usuarioId,
                $cliente ? (string) $cliente->getKey() : null,
            ]));

            return Proyecto::whereIn('cliente_id', $clienteIds)
                ->get()
                ->map(fn (Proyecto $proyecto) => (string) $proyecto->getKey())
                ->all();
        }

        return [];
    }

    public static function authorize(Usuario $usuario, Proyecto $proyecto): void
    {
        $projectIds = self::projectIdsFor($usuario);

        abort_unless(
            $projectIds === null || in_array((string) $proyecto->getKey(), $projectIds, true),
            403,
            'No tienes acceso a este proyecto.',
        );
    }
}