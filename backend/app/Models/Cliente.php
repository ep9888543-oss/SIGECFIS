<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Cliente extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'clientes';

    protected $fillable = [
        'usuario_id',
        'nombre',
        'correo',
        'telefono',
        'empresa',
        'rfc',
        'proyectos_asignados',
        'solicitudes_cambio',
        'estado',
    ];

    protected $casts = [
        'proyectos_asignados' => 'array',
        'solicitudes_cambio' => 'array',
    ];
}
