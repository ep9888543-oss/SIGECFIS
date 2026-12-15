<?php

use App\Http\Controllers\Api\ProyectoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\CostoController;
use App\Http\Controllers\Api\AnticipoController;
use App\Http\Controllers\Api\FacturaController;
use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CotizacionController;
use App\Http\Controllers\Api\MovimientoProyectoController;
use App\Http\Controllers\Api\DashboardController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
	Route::get('me', [AuthController::class, 'me']);
	Route::post('logout', [AuthController::class, 'logout']);
	Route::get('dashboard/resumen', [DashboardController::class, 'resumen']);
	Route::get('dashboard/reporte-pdf', [DashboardController::class, 'reportePdf']);

	Route::apiResource('usuarios', UsuarioController::class)->middleware('role:admin');
	Route::apiResource('proyectos', ProyectoController::class)->only(['index', 'show']);

	Route::middleware('role:admin,gestor')->group(function () {
		Route::get('movimientos-proyecto', [MovimientoProyectoController::class, 'index']);
		Route::post('proyectos', [ProyectoController::class, 'store']);
		Route::put('proyectos/{id}', [ProyectoController::class, 'update']);
		Route::patch('proyectos/{id}', [ProyectoController::class, 'update']);
		Route::apiResource('clientes', ClienteController::class);
		Route::apiResource('costos', CostoController::class);
		Route::apiResource('anticipos', AnticipoController::class);
		Route::apiResource('facturas', FacturaController::class)->except(['index', 'show']);
		Route::patch('proyectos/{id}/solicitudes-cambio/{solicitudId}', [ProyectoController::class, 'resolverSolicitud']);
		Route::patch('proyectos/{id}/cerrar', [ProyectoController::class, 'cerrar']);
			Route::apiResource('cotizaciones', CotizacionController::class)->only(['index', 'store']);
	});

	Route::post('cotizaciones/{id}/decision', [CotizacionController::class, 'decidir'])->middleware('role:cliente');

	Route::delete('proyectos/{id}', [ProyectoController::class, 'destroy'])->middleware('role:admin');
	Route::get('facturas/{id}/pdf', [FacturaController::class, 'pdf']);
	Route::apiResource('facturas', FacturaController::class)->only(['index', 'show']);
	Route::post('auditorias', [AuditoriaController::class, 'store'])->middleware('role:admin,cliente');
	Route::get('auditorias/{id}/pdf', [AuditoriaController::class, 'pdf'])->middleware('role:admin,cliente');
	Route::apiResource('auditorias', AuditoriaController::class)
		->only(['index', 'show'])
		->middleware('role:admin,cliente');

	Route::middleware('role:cliente')->group(function () {
		Route::post('proyectos/{id}/decision', [ProyectoController::class, 'decidirPropuesta']);
		Route::post('proyectos/{id}/solicitudes-cambio', [ProyectoController::class, 'solicitarCambio']);
	});
});
