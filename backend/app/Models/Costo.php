<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Costo extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'costos';

    protected $fillable = [
        'proyecto_id',
        'concepto',
        'tipo',
        'monto',
        'moneda',
        'porcentaje_extra',
        'justificacion',
        'fecha',
    ];

    protected $casts = [
        'monto' => 'float',
        'porcentaje_extra' => 'float',
    ];
}
