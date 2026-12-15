<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class MovimientoProyecto extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'movimientos_proyecto';
    protected $collection = 'movimientos_proyecto';

    protected $fillable = [
        'proyecto_id',
        'usuario_id',
        'rol_usuario',
        'tipo_evento',
        'descripcion',
        'datos_anteriores',
        'datos_nuevos',
        'fecha',
    ];

    protected $casts = [
        'datos_anteriores' => 'array',
        'datos_nuevos' => 'array',
    ];
}
