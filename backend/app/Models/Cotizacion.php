<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Cotizacion extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'cotizaciones';
    protected $collection = 'cotizaciones';

    protected $fillable = [
        'proyecto_id',
        'cliente_id',
        'gestor_id',
        'version',
        'estado',
        'horas_estimadas',
        'tarifa_hora',
        'costo_mano_obra',
        'costos_indirectos',
        'contingencia',
        'margen_porcentaje',
        'subtotal',
        'precio_propuesto',
        'tiempo_estimado_dias',
        'complejidad',
        'incertidumbre',
        'supuestos',
        'exclusiones',
        'motivo_rechazo',
        'fecha_envio',
        'fecha_respuesta',
        'respondida_por',
    ];

    protected $casts = [
        'horas_estimadas' => 'float',
        'tarifa_hora' => 'float',
        'costo_mano_obra' => 'float',
        'costos_indirectos' => 'float',
        'contingencia' => 'float',
        'margen_porcentaje' => 'float',
        'subtotal' => 'float',
        'precio_propuesto' => 'float',
        'tiempo_estimado_dias' => 'integer',
        'incertidumbre' => 'float',
    ];
}
