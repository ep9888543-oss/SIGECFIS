<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'correo' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = Usuario::where('correo', $credentials['correo'])->first();

        if (! $usuario || ! $usuario->activo || ! Hash::check($credentials['password'], $usuario->password)) {
            return response()->json([
                'message' => 'Correo o contraseña incorrectos.',
            ], 422);
        }

        $plainTextToken = $usuario->generateTokenString();
        $storedToken = $usuario->tokens()->create([
            'name' => 'sigecfis-web',
            'token' => hash('sha256', $plainTextToken),
            'abilities' => ['*'],
        ]);
        $token = $storedToken->getKey().'|'.$plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userData($usuario),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userData($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function userData(Usuario $usuario): array
    {
        return [
            'id' => (string) $usuario->getKey(),
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol,
            'permisos' => $usuario->permisos ?? [],
        ];
    }
}