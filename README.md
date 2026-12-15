# SIGECFIS

[![CI](https://github.com/ep9888543-oss/SIGECFIS/actions/workflows/ci.yml/badge.svg)](https://github.com/ep9888543-oss/SIGECFIS/actions/workflows/ci.yml)

SIGECFIS es un sistema para gestionar costos, anticipos, facturación y riesgos de proyectos de servicios. Su propuesta de valor combina el seguimiento financiero con alertas operativas para ayudar a evitar sobrecostos, retrasos y cuentas vencidas.

## Funcionalidades por rol

- **Administrador:** control total, usuarios, proyectos, cotizaciones, costos, anticipos, facturas y auditorías.
- **Gestor:** administra sus proyectos asignados, cotizaciones, costos, anticipos, facturas y movimientos.
- **Cliente:** consulta únicamente sus proyectos, facturas y auditorías; puede aceptar o rechazar propuestas.

## Qué hace único a SIGECFIS

- **Proyección al cierre:** estima el costo final con el ritmo de gasto actual y advierte sobrecostos antes de que ocurran.
- **Antigüedad de cuentas por cobrar:** separa saldos al corriente, de 1–30, 31–60 y más de 60 días.
- **Alertas por correo:** informa al gestor y administradores sobre riesgos altos y facturas atrasadas, con deduplicación diaria.
- **Reporte ejecutivo PDF:** consolida KPIs, riesgos, cobranza y proyecciones en una página carta.

## Capturas

- TODO: dashboard ejecutivo con KPIs y gráficas.
- TODO: alerta de proyección al cierre.
- TODO: antigüedad de cuentas por cobrar.
- TODO: reporte ejecutivo PDF.
- TODO: bandeja de alertas en Mailpit.
- TODO: dashboard del cliente.

## Arquitectura

```mermaid
flowchart LR
    UI[React 19 + Vite] -->|JSON / Sanctum| API[Laravel 12 REST]
    API -->|MongoDB Laravel| DB[(MongoDB)]
    API --> FIN[ProjectFinance]
    API --> ACC[ProjectAccess]
    FIN --> DB
    ACC --> DB
```

- Backend: Laravel 13, Sanctum y MongoDB.
- Frontend: React 19 y Vite.
- Contenedores: Docker Compose.
- Servicios principales: `ProjectFinance`, `ProjectAccess`, `ProjectActivity`.

## Flujo de negocio

```mermaid
flowchart TD
    C[Cotización] --> A[Aceptación del cliente]
    A --> P[Proyecto aprobado]
    P --> CO[Costos y anticipos]
    CO --> F[Facturación y pagos]
    F --> R[Recalculo automático de saldo y alertas]
    R --> CI[Cierre formal]
    CI --> AU[Auditoría permanente]
```

Cada cambio de costos, anticipos o facturas recalcula las finanzas desde las colecciones reales de MongoDB.

## Ejecutar con Docker

```bash
docker compose up -d --build
docker compose exec backend php artisan db:seed --class=DemoSeeder
```

Sistema: http://localhost:5175  
API: http://localhost:8010/api
Mailpit: http://localhost:8025

## Credenciales de demostración

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin.demo@sigecfis.com` | `Admin12345!` |
| Gestor | `gestor1.demo@sigecfis.com` o `gestor2.demo@sigecfis.com` | `Demo12345!` |
| Cliente | `cliente1.demo@sigecfis.com` o `cliente2.demo@sigecfis.com` | `Demo12345!` |

La ejecución de `DemoSeeder` es idempotente y genera cinco proyectos: sano, sobrecosto, retraso, factura vencida y cerrado con auditoría.

## Fórmula de proyección al cierre

`ritmo de gasto = costos acumulados / días transcurridos`

`costo proyectado = ritmo de gasto × duración planificada`

También se calcula `margen proyectado = presupuesto − costo proyectado` y `desviación = costo proyectado − presupuesto`. La alerta `proyeccion_sobrecosto` se activa cuando la desviación es positiva. No se proyectan proyectos cerrados, rechazados o sin días/duración válidos. Esta estimación supone que el ritmo actual permanece constante y no considera cambios de alcance, estacionalidad ni incertidumbre futura.

## Pruebas

Las pruebas usan MongoDB. Ejecútalas dentro del contenedor:

```bash
docker compose up -d mongo backend
docker compose exec backend php artisan test
docker compose exec frontend npm run lint
docker compose exec frontend npm run build
```

Desde el frontend:

```bash
cd frontend
npm run lint
npm run build
```

## Seguridad y configuración

- Los tokens Sanctum expiran después de 480 minutos por defecto.
- CORS se configura con `CORS_ALLOWED_ORIGINS`.
- Las contraseñas de usuario requieren al menos 8 caracteres.
- Producción: usar `APP_DEBUG=false`.

## Roadmap

- Integración con CFDI y contabilidad.
- Reglas de alertas configurables por organización.
- Timbrado CFDI.
- Exportación a Excel.
- Despliegue productivo con certificados, secretos administrados y respaldo.

## Limitaciones conocidas

- Los importes se trabajan en MXN sin integración cambiaria.
- Las facturas pueden generar PDF, pero todavía no cuentan con timbrado CFDI.
- La proyección supone ritmo de gasto constante y no reemplaza una estimación profesional.
- Los correos se capturan en Mailpit durante la demo; producción requiere SMTP administrado.
- La paginación existe en los principales índices; algunas vistas avanzadas pueden requerir filtros adicionales.
- MongoDB es persistente mediante el volumen Docker `mongo_data`.
