<?php

namespace App\Services;

use App\Models\MovimientoProyecto;
use App\Models\Usuario;

class ProjectActivity
{
    public static function registrar(
        string $proyectoId,
        string $tipoEvento,
        string $descripcion,
        ?Usuario $usuario = null,
        array $datosAnteriores = [],
        array $datosNuevos = [],
    ): MovimientoProyecto {
        return MovimientoProyecto::create([
            'proyecto_id' => $proyectoId,
            'usuario_id' => $usuario ? (string) $usuario->getKey() : null,
            'rol_usuario' => $usuario?->rol,
            'tipo_evento' => $tipoEvento,
            'descripcion' => $descripcion,
            'datos_anteriores' => $datosAnteriores,
            'datos_nuevos' => $datosNuevos,
            'fecha' => now()->toIso8601String(),
        ]);
    }
}
