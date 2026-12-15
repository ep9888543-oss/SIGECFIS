<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Proyecto extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'proyectos';

    protected $fillable = [
        'nombre',
        'descripcion',
        'cliente_id',
        'gestor_id',
        'cotizacion_id',
        'presupuesto_inicial',
        'costos_totales',
        'anticipos_totales',
        'total_facturado',
        'total_pagado',
        'saldo_pendiente',
        'fecha_inicio',
        'fecha_fin',
        'duracion_dias',
        'dias_transcurridos',
        'tecnologias',
        'equipo',
        'estado_propuesta',
        'estado',
        'motivo_rechazo',
        'solicitudes_cambio',
        'alertas_riesgo',
        'alertas_notificadas',
        'reporte_final',
        'cerrado_en',
        'cerrado_por',
    ];

    protected $casts = [
        'presupuesto_inicial' => 'float',
        'costos_totales' => 'float',
        'anticipos_totales' => 'float',
        'total_facturado' => 'float',
        'total_pagado' => 'float',
        'saldo_pendiente' => 'float',
        'duracion_dias' => 'integer',
        'dias_transcurridos' => 'integer',
        'tecnologias' => 'array',
        'equipo' => 'array',
        'solicitudes_cambio' => 'array',
        'alertas_riesgo' => 'array',
        'alertas_notificadas' => 'array',
        'reporte_final' => 'array',
    ];
}