<?php

namespace Database\Seeders;

use App\Models\Anticipo;
use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\Costo;
use App\Models\Cotizacion;
use App\Models\Factura;
use App\Models\MovimientoProyecto;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\ProjectFinance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->usuario('Administrador Demo', 'admin.demo@sigecfis.com', 'admin');
        $gestorUno = $this->usuario('María Gestión', 'gestor1.demo@sigecfis.com', 'gestor');
        $gestorDos = $this->usuario('Carlos Operaciones', 'gestor2.demo@sigecfis.com', 'gestor');
        $clienteUno = $this->usuario('Alicia Negocios', 'cliente1.demo@sigecfis.com', 'cliente');
        $clienteDos = $this->usuario('Bruno Compras', 'cliente2.demo@sigecfis.com', 'cliente');

        $perfilUno = Cliente::firstOrCreate(
            ['usuario_id' => (string) $clienteUno->getKey()],
            [
                'nombre' => 'Alicia Negocios',
                'correo' => 'cliente1.demo@sigecfis.com',
                'telefono' => '555-100-1001',
                'empresa' => 'Constructora Horizonte',
                'rfc' => 'HOR010101ABC',
                'proyectos_asignados' => [],
                'solicitudes_cambio' => [],
                'estado' => 'activo',
            ],
        );
        $perfilDos = Cliente::firstOrCreate(
            ['usuario_id' => (string) $clienteDos->getKey()],
            [
                'nombre' => 'Bruno Compras',
                'correo' => 'cliente2.demo@sigecfis.com',
                'telefono' => '555-200-2002',
                'empresa' => 'Industria Sierra',
                'rfc' => 'SIE020202XYZ',
                'proyectos_asignados' => [],
                'solicitudes_cambio' => [],
                'estado' => 'activo',
            ],
        );

        $esquemas = [
            ['nombre' => 'Portal seguro', 'cliente' => $perfilUno, 'gestor' => $gestorUno, 'estado' => 'en_ejecucion', 'presupuesto' => 480000, 'costos' => 270000, 'anticipo' => 120000, 'facturado' => 240000, 'pagado' => 240000, 'duracion' => 90, 'dias' => 45],
            ['nombre' => 'Migración SAP', 'cliente' => $perfilDos, 'gestor' => $gestorUno, 'estado' => 'en_ejecucion', 'presupuesto' => 350000, 'costos' => 410000, 'anticipo' => 70000, 'facturado' => 280000, 'pagado' => 140000, 'duracion' => 75, 'dias' => 55],
            ['nombre' => 'App móvil', 'cliente' => $perfilUno, 'gestor' => $gestorDos, 'estado' => 'en_ejecucion', 'presupuesto' => 620000, 'costos' => 300000, 'anticipo' => 124000, 'facturado' => 310000, 'pagado' => 310000, 'duracion' => 120, 'dias' => 145],
            ['nombre' => 'Automatización', 'cliente' => $perfilDos, 'gestor' => $gestorDos, 'estado' => 'en_ejecucion', 'presupuesto' => 290000, 'costos' => 180000, 'anticipo' => 58000, 'facturado' => 174000, 'pagado' => 87000, 'duracion' => 60, 'dias' => 45],
            ['nombre' => 'Auditoría ejecutiva', 'cliente' => $perfilUno, 'gestor' => $gestorUno, 'estado' => 'finalizado', 'presupuesto' => 420000, 'costos' => 360000, 'anticipo' => 84000, 'facturado' => 420000, 'pagado' => 420000, 'duracion' => 80, 'dias' => 78],
        ];

        foreach ($esquemas as $indice => $esquema) {
            $proyecto = Proyecto::firstOrCreate(['nombre' => $esquema['nombre']], [
                'descripcion' => 'Proyecto demostrativo generado automáticamente.',
                'cliente_id' => (string) $esquema['cliente']->getKey(),
                'gestor_id' => (string) $esquema['gestor']->getKey(),
                'presupuesto_inicial' => $esquema['presupuesto'],
                'fecha_inicio' => now()->subDays($esquema['dias'] + 10)->toDateString(),
                'fecha_fin' => now()->addDays(max(1, $esquema['duracion'] - $esquema['dias']))->toDateString(),
                'duracion_dias' => $esquema['duracion'],
                'dias_transcurridos' => $esquema['dias'],
                'tecnologias' => ['Laravel', 'React', 'MongoDB'],
                'equipo' => ['Arquitectura', 'Desarrollo', 'Calidad'],
                'estado_propuesta' => 'aceptada',
                'estado' => $esquema['estado'],
                'motivo_rechazo' => null,
                'solicitudes_cambio' => [],
            ]);
            $proyecto->update([
                'cliente_id' => (string) $esquema['cliente']->getKey(),
                'gestor_id' => (string) $esquema['gestor']->getKey(),
                'presupuesto_inicial' => $esquema['presupuesto'],
                'fecha_inicio' => now()->subDays($esquema['dias'] + 10)->toDateString(),
                'fecha_fin' => now()->addDays(max(1, $esquema['duracion'] - $esquema['dias']))->toDateString(),
                'duracion_dias' => $esquema['duracion'],
                'dias_transcurridos' => $esquema['dias'],
                'estado_propuesta' => 'aceptada',
                'estado' => $esquema['estado'],
            ]);

            $projectId = (string) $proyecto->getKey();
            Costo::where('proyecto_id', $projectId)->delete();
            Anticipo::where('proyecto_id', $projectId)->delete();
            Factura::where('proyecto_id', $projectId)->delete();
            Cotizacion::where('proyecto_id', $projectId)->delete();
            MovimientoProyecto::where('proyecto_id', $projectId)->delete();

            Cotizacion::create([
                'proyecto_id' => $projectId,
                'cliente_id' => (string) $esquema['cliente']->getKey(),
                'gestor_id' => (string) $esquema['gestor']->getKey(),
                'version' => 1,
                'estado' => 'aceptada',
                'horas_estimadas' => round($esquema['presupuesto'] / 500, 2),
                'tarifa_hora' => 500,
                'costo_mano_obra' => round($esquema['presupuesto'] * 0.65, 2),
                'costos_indirectos' => round($esquema['presupuesto'] * 0.10, 2),
                'contingencia' => round($esquema['presupuesto'] * 0.05, 2),
                'margen_porcentaje' => 20,
                'subtotal' => round($esquema['presupuesto'] * 0.75, 2),
                'precio_propuesto' => $esquema['presupuesto'],
                'tiempo_estimado_dias' => $esquema['duracion'],
                'complejidad' => $indice === 1 ? 'critica' : 'alta',
                'incertidumbre' => 1.2,
                'supuestos' => 'Alcance comercial cerrado para la demostración.',
                'exclusiones' => 'Licencias externas y servicios de terceros.',
                'fecha_envio' => now()->subDays(30)->toIso8601String(),
            ]);

            Costo::create([
                'proyecto_id' => $projectId,
                'concepto' => 'Servicios técnicos y operación',
                'tipo' => 'operativo',
                'monto' => $esquema['costos'],
                'moneda' => 'MXN',
                'porcentaje_extra' => 0,
                'justificacion' => 'Costos acumulados del proyecto de demostración.',
                'fecha' => now()->subDays(5)->toDateString(),
            ]);
            Anticipo::create([
                'proyecto_id' => $projectId,
                'cliente_id' => (string) $esquema['cliente']->getKey(),
                'monto' => $esquema['anticipo'],
                'moneda' => 'MXN',
                'metodo_pago' => 'transferencia',
                'referencia' => 'DEMO-' . ($indice + 1) . '-ANT',
                'fecha' => now()->subDays(20)->toDateString(),
            ]);

            $vencimientos = [0, 20, 45, 75, 15];
            $estadoFactura = $vencimientos[$indice] > 0
                ? 'atrasada'
                : ($esquema['pagado'] >= $esquema['facturado'] ? 'pagada' : 'parcial');
            Factura::create([
                'proyecto_id' => $projectId,
                'cliente_id' => (string) $esquema['cliente']->getKey(),
                'folio' => 'DEMO-' . ($indice + 1) . '-001',
                'monto' => $esquema['facturado'],
                'monto_pagado' => $esquema['pagado'],
                'moneda' => 'MXN',
                'estado_pago' => $estadoFactura,
                'fecha_emision' => now()->subDays(30)->toDateString(),
                'fecha_vencimiento' => $vencimientos[$indice] > 0
                    ? now()->subDays($vencimientos[$indice])->toDateString()
                    : now()->toDateString(),
            ]);

            if (in_array($indice, [0, 2], true)) {
                Factura::create([
                    'proyecto_id' => $projectId,
                    'cliente_id' => (string) $esquema['cliente']->getKey(),
                    'folio' => 'DEMO-' . ($indice + 1) . '-002',
                    'monto' => 10000,
                    'monto_pagado' => 0,
                    'moneda' => 'MXN',
                    'estado_pago' => $indice === 0 ? 'pendiente' : 'atrasada',
                    'fecha_emision' => now()->subDays($indice === 0 ? 5 : 50)->toDateString(),
                    'fecha_vencimiento' => $indice === 0
                        ? now()->toDateString()
                        : now()->subDays(45)->toDateString(),
                ]);
            }

            MovimientoProyecto::create([
                'proyecto_id' => $projectId,
                'usuario_id' => (string) $esquema['gestor']->getKey(),
                'rol_usuario' => 'gestor',
                'tipo_evento' => 'demo_generada',
                'descripcion' => 'Se cargaron datos demostrativos coherentes para la presentación.',
                'datos_anteriores' => [],
                'datos_nuevos' => ['presupuesto' => $esquema['presupuesto'], 'estado' => $esquema['estado']],
                'fecha' => now()->toIso8601String(),
            ]);

            ProjectFinance::recalculate($proyecto);

            if ($esquema['estado'] === 'finalizado') {
                Auditoria::where('proyecto_id', $projectId)->delete();
                $proyecto->update(['cerrado_en' => now()->toIso8601String(), 'cerrado_por' => (string) $admin->getKey()]);
                Auditoria::create([
                    'proyecto_id' => $projectId,
                    'cliente_id' => (string) $esquema['cliente']->getKey(),
                    'tipo' => 'cierre_completo',
                    'titulo' => 'Auditoría de cierre - ' . $proyecto->nombre,
                    'resumen' => 'Cierre ejecutivo generado con costos, facturación y cumplimiento demostrativos.',
                    'reporte_costos' => [
                        'presupuesto_inicial' => $proyecto->presupuesto_inicial,
                        'costos_totales' => $proyecto->costos_totales,
                        'total_facturado' => $proyecto->total_facturado,
                        'total_pagado' => $proyecto->total_pagado,
                        'saldo_pendiente' => $proyecto->saldo_pendiente,
                    ],
                    'reporte_auditoria' => [
                        'estado_proyecto' => 'finalizado',
                        'total_solicitudes_cambio' => 0,
                        'total_impacto_cambios_aprobados' => 0,
                        'total_alertas_riesgo' => count($proyecto->alertas_riesgo ?? []),
                    ],
                    'no_borrable' => true,
                    'generada_en' => now()->toIso8601String(),
                ]);
            }
        }

        $this->command->info('Credenciales demo:');
        $this->command->info('Admin: admin.demo@sigecfis.com / Admin12345!');
        $this->command->info('Gestores: gestor1.demo@sigecfis.com, gestor2.demo@sigecfis.com / Demo12345!');
        $this->command->info('Clientes: cliente1.demo@sigecfis.com, cliente2.demo@sigecfis.com / Demo12345!');
    }

    private function usuario(string $nombre, string $correo, string $rol): Usuario
    {
        $usuario = Usuario::firstOrCreate(['correo' => $correo], [
            'nombre' => $nombre,
            'password' => Hash::make($rol === 'admin' ? 'Admin12345!' : 'Demo12345!'),
            'rol' => $rol,
            'permisos' => $rol === 'admin'
                ? ['gestionar_usuarios', 'asignar_roles', 'modificar_permisos', 'ver_todo']
                : [],
            'activo' => true,
        ]);
        $usuario->update([
            'nombre' => $nombre,
            'password' => Hash::make($rol === 'admin' ? 'Admin12345!' : 'Demo12345!'),
            'rol' => $rol,
            'activo' => true,
        ]);
        return $usuario;
    }
}
