<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PruebaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'mensaje' => 'La API REST de Laravel funciona correctamente',
            'estado' => true
        ]);
    }
}