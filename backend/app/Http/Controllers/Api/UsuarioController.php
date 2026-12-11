<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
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
        $this->authorizeAdministrator($request);

        $query = Usuario::query();

        if ($request->filled('rol')) {
            $query->where('rol', $request->input('rol'));
        }

        $usuarios = $query->get();
        $usuarios->each(function (Usuario $usuario): void {
            $cliente = Cliente::where('usuario_id', (string) $usuario->getKey())->first();
            $usuario->setAttribute('empresa', $cliente?->empresa);
            $usuario->setAttribute('telefono', $cliente?->telefono);
        });

        return response()->json([
            'estado' => true,
            'datos' => $usuarios,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdministrator($request);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'correo')],
            'password' => ['required', 'string', 'min:6'],
            'rol' => ['required', 'string', Rule::in(self::ROLES_VALIDOS)],
            'empresa' => ['nullable', 'string', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'permisos' => ['nullable', 'array'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $clientFields = array_intersect_key($validated, array_flip(['empresa', 'telefono']));
        unset($validated['empresa'], $validated['telefono']);

        $validated['password'] = Hash::make($validated['password']);
        $validated['permisos'] = $validated['permisos'] ?? $this->permisosPorDefecto($validated['rol']);
        $validated['activo'] = $validated['activo'] ?? true;

        $usuario = Usuario::create($validated);
        $this->syncClientProfile($usuario, $clientFields);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Usuario creado correctamente',
            'datos' => $usuario,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->authorizeAdministrator($request);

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
        $this->authorizeAdministrator($request);

        $usuario = Usuario::find($id);

        if (! $usuario) {
            return response()->json([
                'estado' => false,
                'mensaje' => 'Usuario no encontrado',
            ], 404);
        }

        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'correo' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('usuarios', 'correo')->ignore($usuario->_id ?? $usuario->id, '_id')],
            'password' => ['sometimes', 'required', 'string', 'min:6'],
            'rol' => ['sometimes', 'required', 'string', Rule::in(self::ROLES_VALIDOS)],
            'empresa' => ['nullable', 'string', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'permisos' => ['nullable', 'array'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $clientFields = array_intersect_key($validated, array_flip(['empresa', 'telefono']));
        unset($validated['empresa'], $validated['telefono']);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        if (isset($validated['rol']) && ! array_key_exists('permisos', $validated)) {
            $validated['permisos'] = $this->permisosPorDefecto($validated['rol']);
        }

        $usuario->update($validated);
        $this->syncClientProfile($usuario, $clientFields);

        return response()->json([
            'estado' => true,
            'mensaje' => 'Usuario actualizado correctamente',
            'datos' => $usuario,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorizeAdministrator($request);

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

    private function authorizeAdministrator(Request $request): void
    {
        abort_unless($request->user()?->rol === 'admin', 403, 'Solo el administrador puede gestionar usuarios.');
    }

    private function syncClientProfile(Usuario $usuario, array $clientFields = []): void
    {
        if ($usuario->rol !== 'cliente') {
            return;
        }

        $cliente = Cliente::firstOrNew(['usuario_id' => (string) $usuario->getKey()]);
        $cliente->nombre = $usuario->nombre;
        $cliente->correo = $usuario->correo;
        $cliente->estado = $usuario->activo ? 'activo' : 'inactivo';

        foreach (['empresa', 'telefono'] as $field) {
            if (array_key_exists($field, $clientFields)) {
                $cliente->{$field} = $clientFields[$field];
            }
        }

        $cliente->save();
    }
}