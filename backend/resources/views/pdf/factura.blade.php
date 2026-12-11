<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->folio }}</title>
    <style>
        @page { margin: 38px 42px; }
        body { color: #202b42; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .header { border-bottom: 3px solid #18866f; padding-bottom: 18px; }
        .brand { color: #176f5d; font-size: 21px; font-weight: bold; }
        .subtitle { color: #758096; margin-top: 5px; }
        .invoice-title { color: #202b42; font-size: 26px; margin: 22px 0 4px; }
        .folio { color: #176f5d; font-size: 13px; font-weight: bold; }
        table { border-collapse: collapse; width: 100%; }
        .details { margin: 24px 0; }
        .details td { padding: 5px 0; vertical-align: top; width: 50%; }
        .label { color: #758096; font-size: 9px; text-transform: uppercase; }
        .value { color: #202b42; font-size: 12px; font-weight: bold; margin-top: 4px; }
        .line-items th { background: #f0f6f4; color: #176f5d; font-size: 9px; padding: 10px; text-align: left; text-transform: uppercase; }
        .line-items td { border-bottom: 1px solid #e6e9f0; padding: 12px 10px; }
        .amount { text-align: right; white-space: nowrap; }
        .totals { margin: 18px 0 0 auto; width: 46%; }
        .totals td { padding: 7px 4px; }
        .total { border-top: 2px solid #18866f; color: #176f5d; font-size: 15px; font-weight: bold; }
        .status { background: #f0f6f4; border-radius: 3px; color: #176f5d; display: inline-block; font-weight: bold; padding: 5px 9px; }
        .footer { border-top: 1px solid #e6e9f0; color: #758096; font-size: 9px; margin-top: 48px; padding-top: 12px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">SIGECFIS</div>
        <div class="subtitle">Sistema de Gestión y Control Financiero</div>
    </header>

    <h1 class="invoice-title">Factura</h1>
    <div class="folio">Folio: {{ $factura->folio }}</div>

    <table class="details">
        <tr>
            <td>
                <div class="label">Cliente</div>
                <div class="value">{{ $cliente->nombre ?? 'Cliente' }}</div>
                <div>{{ $cliente->empresa ?? '' }}</div>
                <div>{{ $cliente->correo ?? '' }}</div>
                <div>{{ $cliente->telefono ?? '' }}</div>
            </td>
            <td>
                <div class="label">Proyecto</div>
                <div class="value">{{ $proyecto->nombre }}</div>
                <div class="label" style="margin-top: 14px;">Estado de pago</div>
                <div style="margin-top: 5px;"><span class="status">{{ ucfirst($factura->estado_pago ?? 'pendiente') }}</span></div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="label">Fecha de emisión</div>
                <div class="value">{{ $factura->fecha_emision ?? '—' }}</div>
            </td>
            <td>
                <div class="label">Fecha de vencimiento</div>
                <div class="value">{{ $factura->fecha_vencimiento ?? '—' }}</div>
            </td>
        </tr>
    </table>

    <table class="line-items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="amount">Importe</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Servicios del proyecto: {{ $proyecto->nombre }}</td>
                <td class="amount">{{ $factura->moneda ?? 'MXN' }} ${{ number_format((float) $factura->monto, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="amount">${{ number_format((float) $factura->monto, 2) }}</td>
        </tr>
        <tr>
            <td>Pagado</td>
            <td class="amount">${{ number_format((float) ($factura->monto_pagado ?? 0), 2) }}</td>
        </tr>
        <tr class="total">
            <td>Saldo pendiente</td>
            <td class="amount">${{ number_format(max(0, (float) $factura->monto - (float) ($factura->monto_pagado ?? 0)), 2) }}</td>
        </tr>
    </table>

    <footer class="footer">Documento de control interno generado por SIGECFIS.</footer>
</body>
</html>