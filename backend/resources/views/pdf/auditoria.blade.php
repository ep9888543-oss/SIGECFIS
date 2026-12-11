<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Auditoría {{ $auditoria->titulo }}</title>
    <style>
        @page { margin: 38px 42px; }
        body { color: #202b42; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .header { border-bottom: 3px solid #18866f; padding-bottom: 16px; }
        .brand { color: #176f5d; font-size: 21px; font-weight: bold; }
        .subtitle { color: #758096; margin-top: 5px; }
        h1 { font-size: 22px; margin: 22px 0 5px; }
        h2 { border-bottom: 1px solid #dfe7e4; color: #176f5d; font-size: 13px; margin: 24px 0 8px; padding-bottom: 6px; }
        .meta { color: #667085; line-height: 1.7; }
        .summary { background: #f3f8f6; border-left: 3px solid #18866f; line-height: 1.6; margin-top: 16px; padding: 12px; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #f0f6f4; color: #176f5d; font-size: 9px; padding: 8px; text-align: left; text-transform: uppercase; }
        td { border-bottom: 1px solid #e6e9f0; line-height: 1.5; padding: 8px; vertical-align: top; }
        .number { text-align: right; white-space: nowrap; }
        .status { color: #176f5d; font-weight: bold; }
        .empty { color: #758096; font-style: italic; padding: 8px 0; }
        .footer { border-top: 1px solid #e6e9f0; color: #758096; font-size: 8px; margin-top: 34px; padding-top: 10px; }
    </style>
</head>
<body>
    @php
        $costReport = $auditoria->reporte_costos ?? [];
        $auditReport = $auditoria->reporte_auditoria ?? [];
        $changes = $auditReport['solicitudes_cambio'] ?? [];
        $risks = $auditReport['alertas_riesgo'] ?? [];
        $currency = $auditoria->reporte_costos['moneda'] ?? 'MXN';
    @endphp

    <header class="header">
        <div class="brand">SIGECFIS</div>
        <div class="subtitle">Reporte de control y auditoría</div>
    </header>

    <h1>{{ $auditoria->titulo }}</h1>
    <div class="meta">
        <strong>Proyecto:</strong> {{ $proyecto->nombre }}<br>
        <strong>Cliente:</strong> {{ $cliente->nombre ?? 'Cliente' }}{{ $cliente?->empresa ? ' · ' . $cliente->empresa : '' }}<br>
        <strong>Tipo:</strong> {{ ucfirst($auditoria->tipo ?? 'proyecto') }}<br>
        <strong>Generada:</strong> {{ $auditoria->generada_en ?? '—' }}<br>
        <strong>Estado del proyecto:</strong> <span class="status">{{ $auditReport['estado_proyecto'] ?? $proyecto->estado ?? '—' }}</span>
    </div>

    @if($auditoria->resumen)
        <div class="summary">{{ $auditoria->resumen }}</div>
    @endif

    <h2>Resumen financiero</h2>
    <table>
        <tbody>
            <tr><td>Presupuesto inicial</td><td class="number">{{ $currency }} ${{ number_format((float) ($costReport['presupuesto_inicial'] ?? 0), 2) }}</td></tr>
            <tr><td>Costos totales</td><td class="number">{{ $currency }} ${{ number_format((float) ($costReport['costos_totales'] ?? 0), 2) }}</td></tr>
            <tr><td>Variación del presupuesto</td><td class="number">{{ $currency }} ${{ number_format((float) ($costReport['variacion_presupuesto'] ?? 0), 2) }}</td></tr>
            <tr><td>Anticipos recibidos</td><td class="number">{{ $currency }} ${{ number_format((float) ($costReport['anticipos_totales'] ?? 0), 2) }}</td></tr>
            <tr><td>Total facturado</td><td class="number">{{ $currency }} ${{ number_format((float) ($costReport['total_facturado'] ?? 0), 2) }}</td></tr>
            <tr><td>Total pagado</td><td class="number">{{ $currency }} ${{ number_format((float) ($costReport['total_pagado'] ?? 0), 2) }}</td></tr>
            <tr><td><strong>Saldo pendiente</strong></td><td class="number"><strong>{{ $currency }} ${{ number_format((float) ($costReport['saldo_pendiente'] ?? 0), 2) }}</strong></td></tr>
        </tbody>
    </table>

    <h2>Solicitudes de cambio</h2>
    @if(count($changes) > 0)
        <table>
            <thead><tr><th>Descripción</th><th>Estado y respuesta</th><th class="number">Impacto</th><th>Factura</th></tr></thead>
            <tbody>
                @foreach($changes as $change)
                    <tr>
                        <td>{{ $change['descripcion'] ?? '—' }}</td>
                        <td>{{ $change['estado'] ?? '—' }}{{ !empty($change['respuesta']) ? ': ' . $change['respuesta'] : '' }}</td>
                        <td class="number">{{ $currency }} ${{ number_format((float) ($change['impacto_estimado'] ?? 0), 2) }}</td>
                        <td>{{ $change['folio_factura'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty">No hay solicitudes de cambio registradas.</div>
    @endif

    <h2>Alertas de riesgo</h2>
    @if(count($risks) > 0)
        <table>
            <thead><tr><th>Tipo</th><th>Detalle</th></tr></thead>
            <tbody>
                @foreach($risks as $risk)
                    <tr><td>{{ ucfirst($risk['tipo'] ?? 'riesgo') }}</td><td>{{ $risk['mensaje'] ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty">No se registraron alertas de riesgo.</div>
    @endif

    <div class="footer">Documento generado por SIGECFIS · {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>