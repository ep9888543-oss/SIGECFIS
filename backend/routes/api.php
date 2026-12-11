<?php

use App\Http\Controllers\Api\ProyectoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\CostoController;
use App\Http\Controllers\Api\AnticipoController;
use App\Http\Controllers\Api\FacturaController;
use App\Http\Controllers\Api\AuditoriaController;
use Illuminate\Support\Facades\Route;

Route::apiResource('usuarios', UsuarioController::class);
Route::apiResource('proyectos', ProyectoController::class);
Route::apiResource('clientes', ClienteController::class);
Route::apiResource('costos', CostoController::class);
Route::apiResource('anticipos', AnticipoController::class);
Route::apiResource('facturas', FacturaController::class);
Route::apiResource('auditorias', AuditoriaController::class);
