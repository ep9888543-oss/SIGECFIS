<?php

use App\Http\Controllers\Api\ProyectoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\PruebaController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\CostoController;
use App\Http\Controllers\Api\AnticipoController;
use App\Http\Controllers\Api\FacturaController;
use App\Http\Controllers\Api\AuditoriaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/prueba', [PruebaController::class, 'index']);

Route::apiResource('usuarios', UsuarioController::class);
Route::apiResource('proyectos', ProyectoController::class);
Route::apiResource('clientes', ClienteController::class);
Route::apiResource('costos', CostoController::class);
Route::apiResource('anticipos', AnticipoController::class);
Route::apiResource('facturas', FacturaController::class);
Route::apiResource('auditorias', AuditoriaController::class);
