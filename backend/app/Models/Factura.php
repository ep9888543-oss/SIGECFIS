<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Factura extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'facturas';

    protected $fillable = [
        'proyecto_id',
        'cliente_id',
        'solicitud_cambio_id',
        'folio',
        'monto',
        'monto_pagado',
        'moneda',
        'estado_pago',
        'fecha_emision',
        'fecha_vencimiento',
    ];

    protected $casts = [
        'monto' => 'float',
        'monto_pagado' => 'float',
    ];
}
