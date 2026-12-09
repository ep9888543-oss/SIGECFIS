<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Usuario extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'usuarios';

    protected $fillable = [
        'nombre',
        'correo',
        'password',
        'rol',
        'permisos',
        'activo',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'permisos' => 'array',
        'activo' => 'boolean',
    ];
}
