<?php

namespace App\Services;

use App\Mail\ProjectAlertMail;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Support\Facades\Mail;

class ProjectAlertNotifier
{
    public static function notifyFinanceAlerts(Proyecto $proyecto, array $anteriores, array $actuales): void
    {
        $tiposAnteriores = array_column($anteriores, 'tipo');

        foreach ($actuales as $alerta) {
            if (($alerta['gravedad'] ?? '') !== 'alta' || in_array($alerta['tipo'] ?? '', $tiposAnteriores, true)) {
                continue;
            }

            self::send(
                $proyecto,
                'finanza:' . ($alerta['tipo'] ?? 'riesgo'),
                $alerta['mensaje'] ?? 'Se detectó una alerta financiera.',
                'alta',
                $alerta['tipo'] ?? 'riesgo',
            );
        }
    }

    public static function notifyInvoiceOverdue(Proyecto $proyecto, Factura $factura): void
    {
        self::send(
            $proyecto,
            'factura:' . (string) $factura->getKey(),
            'La factura ' . ($factura->folio ?? '') . ' pasó a estado atrasada.',
            'alta',
            'factura_atrasada',
        );
    }

    private static function send(Proyecto $proyecto, string $key, string $message, string $severity, string $type): void
    {
        $date = now()->toDateString();
        $notificationKey = $key . ':' . $date;
        $notified = $proyecto->alertas_notificadas ?? [];
        if (in_array($notificationKey, $notified, true)) {
            return;
        }

        $recipients = self::recipients($proyecto);
        if ($recipients === []) {
            return;
        }

        Mail::to($recipients)->send(new ProjectAlertMail(
            (string) $proyecto->nombre,
            $message,
            $severity,
            $type,
        ));

        $notified[] = $notificationKey;
        $proyecto->update(['alertas_notificadas' => array_values(array_unique($notified))]);
    }

    private static function recipients(Proyecto $proyecto): array
    {
        $emails = [];
        if ($proyecto->gestor_id) {
            $gestor = Usuario::find((string) $proyecto->gestor_id);
            if ($gestor?->correo) {
                $emails[] = $gestor->correo;
            }
        }

        foreach (Usuario::where('rol', 'admin')->get() as $admin) {
            if ($admin->correo) {
                $emails[] = $admin->correo;
            }
        }

        return array_values(array_unique($emails));
    }
}
