<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Auditoria extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'auditorias';

    protected $fillable = [
        'proyecto_id',
        'cliente_id',
        'tipo',
        'titulo',
        'resumen',
        'reporte_costos',
        'reporte_auditoria',
        'no_borrable',
        'generada_en',
    ];

    protected $casts = [
        'reporte_costos' => 'array',
        'reporte_auditoria' => 'array',
        'no_borrable' => 'boolean',
    ];
}
