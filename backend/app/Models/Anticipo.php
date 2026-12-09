<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Anticipo extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'anticipos';

    protected $fillable = [
        'proyecto_id',
        'cliente_id',
        'monto',
        'moneda',
        'metodo_pago',
        'referencia',
        'fecha',
    ];

    protected $casts = [
        'monto' => 'float',
    ];
}
