<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use MongoDB\Laravel\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    use HasApiTokens;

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
