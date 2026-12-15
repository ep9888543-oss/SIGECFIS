<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte ejecutivo SIGECFIS</title>
    <style>
        @page { margin: 30px 34px; }
        body { color: #202b42; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .header { border-bottom: 3px solid #18866f; padding-bottom: 12px; }
        .brand { color: #176f5d; font-size: 20px; font-weight: bold; }
        .subtitle { color: #758096; margin-top: 3px; }
        .date { float: right; color: #667085; margin-top: -24px; }
        h1 { font-size: 22px; margin: 16px 0 3px; }
        .intro { color: #667085; margin: 0 0 14px; }
        .kpis { width: 100%; border-spacing: 7px; margin: 0 -7px 12px; }
        .kpi { width: 25%; background: #f0f6f4; border: 1px solid #dce8e4; padding: 8px; vertical-align: top; }
        .kpi-label { color: #667085; font-size: 7px; text-transform: uppercase; }
        .kpi-value { color: #176f5d; font-size: 12px; font-weight: bold; margin-top: 4px; }
        h2 { color: #176f5d; font-size: 12px; margin: 14px 0 7px; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #f0f6f4; color: #176f5d; padding: 6px; text-align: left; text-transform: uppercase; font-size: 7px; }
        td { border-bottom: 1px solid #e6e9f0; padding: 6px; vertical-align: top; }
        .amount { text-align: right; white-space: nowrap; }
        .severity { border-radius: 3px; padding: 2px 5px; font-weight: bold; text-transform: uppercase; }
        .alta { background: #fee4e2; color: #b42318; }
        .media { background: #fef0c7; color: #b54708; }
        .baja { background: #ecfdf3; color: #027a48; }
        .muted { color: #667085; }
        .footer { border-top: 1px solid #e6e9f0; color: #758096; font-size: 7px; margin-top: 18px; padding-top: 8px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">SIGECFIS</div>
        <div class="subtitle">Reporte ejecutivo de gestión financiera</div>
        <div class="date">{{ $fecha }}</div>
    </header>

    <h1>Resumen ejecutivo</h1>
    <p class="intro">Visión consolidada de presupuesto, rentabilidad, riesgo y cobranza.</p>

    <table class="kpis">
        <tr>
            <td class="kpi"><div class="kpi-label">Presupuesto</div><div class="kpi-value">${{ number_format($datos['total_presupuestado'], 2) }}</div></td>
            <td class="kpi"><div class="kpi-label">Costos</div><div class="kpi-value">${{ number_format($datos['costos_totales'], 2) }}</div></td>
            <td class="kpi"><div class="kpi-label">Cobrado</div><div class="kpi-value">${{ number_format($datos['total_cobrado'], 2) }}</div></td>
            <td class="kpi"><div class="kpi-label">Margen real</div><div class="kpi-value">${{ number_format($datos['margen_real'], 2) }}</div></td>
        </tr>
        <tr>
            <td class="kpi"><div class="kpi-label">Facturado</div><div class="kpi-value">${{ number_format($datos['total_facturado'], 2) }}</div></td>
            <td class="kpi"><div class="kpi-label">Anticipos</div><div class="kpi-value">${{ number_format($datos['total_anticipos'], 2) }}</div></td>
            <td class="kpi" colspan="2"><div class="kpi-label">Saldo pendiente</div><div class="kpi-value">${{ number_format($datos['saldo_pendiente'], 2) }}</div></td>
        </tr>
    </table>

    <h2>Proyectos en riesgo</h2>
    <table>
        <thead><tr><th>Proyecto</th><th>Severidad</th><th>Motivo</th></tr></thead>
        <tbody>
        @forelse ($datos['proyectos_en_riesgo'] as $riesgo)
            <tr>
                <td>{{ $riesgo['nombre'] }}</td>
                <td><span class="severity {{ $riesgo['gravedad'] }}">{{ $riesgo['gravedad'] }}</span></td>
                <td>{{ implode(' · ', array_column($riesgo['alertas'], 'mensaje')) }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">No existen alertas activas.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Antigüedad de cuentas por cobrar</h2>
    <table>
        <thead><tr><th>Rango</th><th class="amount">Saldo</th><th class="amount">Facturas</th></tr></thead>
        <tbody>
        @foreach ($datos['antiguedad_cxc'] as $rango => $item)
            <tr>
                <td>{{ ['al_corriente' => 'Al corriente', '1_30' => '1–30 días', '31_60' => '31–60 días', 'mas_60' => 'Más de 60 días'][$rango] }}</td>
                <td class="amount">${{ number_format($item['monto'], 2) }}</td>
                <td class="amount">{{ $item['facturas'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2>Proyección al cierre</h2>
    <table>
        <thead><tr><th>Proyecto</th><th class="amount">Costo proyectado</th><th class="amount">Desviación</th><th>Estado</th></tr></thead>
        <tbody>
        @forelse ($datos['proyecciones'] as $proyeccion)
            <tr>
                <td>{{ $proyeccion['nombre'] }}</td>
                <td class="amount">${{ number_format($proyeccion['costo_proyectado'], 2) }}</td>
                <td class="amount">${{ number_format($proyeccion['desviacion'], 2) }}</td>
                <td>{{ $proyeccion['desviacion'] > 0 ? 'Riesgo de sobrecosto' : 'Dentro del presupuesto' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">Sin proyecciones disponibles.</td></tr>
        @endforelse
        </tbody>
    </table>

    <footer class="footer">Documento generado automáticamente por SIGECFIS. Los valores corresponden al estado actual de los proyectos visibles para el usuario.</footer>
</body>
</html>
