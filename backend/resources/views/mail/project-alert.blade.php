<!doctype html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #202b42; line-height: 1.5;">
    <h1 style="color: #176f5d; font-size: 20px;">SIGECFIS · Alerta {{ strtoupper($severity) }}</h1>
    <p>Se detectó una alerta en el proyecto <strong>{{ $projectName }}</strong>.</p>
    <p style="background: #f0f6f4; border-left: 4px solid #18866f; padding: 12px;">{{ $alertMessage }}</p>
    <p>Tipo: {{ str_replace('_', ' ', ucfirst($alertType)) }}</p>
    <p style="color: #667085; font-size: 12px;">Este aviso fue generado automáticamente por SIGECFIS.</p>
</body>
</html>
