<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    private const ROLES_VALIDOS = ['admin', 'gestor', 'cliente'];

    public function index(Request $request): JsonResponse
    {
        $query = Usuario::query();

        if ($request->filled('rol')) {
            $query->where('rol', $request->input('rol'));
        }

        return response()->json([
            'estado' => true,
            'datos' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        // Regla del documento: solo el administrador crea cuentas y asigna roles
        if ($request->filled('actor_rol') && $request->input('actor_rol') !== 'admin') {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Solo el Administrador del sistema puede crear cuentas o asignar roles',
            ], 403);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'correo')],
            'password' => ['required', 'string', 'min:6'],
            'rol' => ['required', 'string', Rule::in(self::ROLES_VALIDOS)],
            'permisos' => ['nullable', 'array'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['permisos'] = $validated['permisos'] ?? $this->permisosPorDefecto($validated['rol']);
        $validated['activo'] = $validated['activo'] ?? true;

        $usuario = Usuario::create($validated);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Usuario creado correctamente',
            'datos' => $usuario,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $usuario = Usuario::find($id);

        if (! $usuario) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Usuario no encontrado',
            ], 404);
        }

        return response()->json([
            'estado' => true,
            'datos' => $usuario,
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $usuario = Usuario::find($id);

        if (! $usuario) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Usuario no encontrado',
            ], 404);
        }

        // Regla del documento: solo el administrador asigna roles o modifica permisos
        $modificandoRolOPermisos = $request->hasAny(['rol', 'permisos']);
        if ($modificandoRolOPermisos && $request->filled('actor_rol') && $request->input('actor_rol') !== 'admin') {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Solo el Administrador del sistema puede asignar roles o modificar permisos',
            ], 403);
        }

        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'correo' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('usuarios', 'correo')->ignore($usuario->_id ?? $usuario->id, '_id')],
            'password' => ['sometimes', 'required', 'string', 'min:6'],
            'rol' => ['sometimes', 'required', 'string', Rule::in(self::ROLES_VALIDOS)],
            'permisos' => ['nullable', 'array'],
            'activo' => ['nullable', 'boolean'],
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $usuario->update($validated);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Usuario actualizado correctamente',
            'datos' => $usuario,
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $usuario = Usuario::find($id);

        if (! $usuario) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Usuario no encontrado',
            ], 404);
        }

        $usuario->delete();

        return response()->json([
            'estado' => true,
            'mensaje' => 'Usuario eliminado correctamente',
        ]);
    }

    private function permisosPorDefecto(string $rol): array
    {
        return match ($rol) {
            'admin' => ['gestionar_usuarios', 'asignar_roles', 'modificar_permisos', 'ver_todo'],
            'gestor' => ['gestionar_proyectos', 'definir_presupuesto_tiempos', 'registrar_movimientos', 'evaluar_cambios', 'generar_reportes'],
            'cliente' => ['ver_avances_presupuesto_facturas', 'aprobar_rechazar_propuesta', 'solicitar_cambios', 'ver_reportes_auditorias'],
            default => [],
        };
    }
}