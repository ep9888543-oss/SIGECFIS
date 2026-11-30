# SIGECFIS – Sistema de Gestión y Control Financiero de Proyectos de Software

ITMA II · Aplicaciones Web Back End

Plataforma web para administrar proyectos de software, controlar costos, registrar avances
y permitir que los clientes consulten el estado financiero de sus proyectos.
Incluye el **Radar Inteligente** (detección de riesgos financieros) y **auditoría** por cliente y por proyecto.

## Stack
| Capa | Tecnología |
|---|---|
| Backend | Laravel 11 + Sanctum |
| Frontend | React (Vite) |
| Base de datos | MariaDB 11 |
| Infraestructura | Docker / Docker Compose |

## Roles
- **Administrador**: usuarios, roles, permisos, auditoría global.
- **Gestor de proyectos**: proyectos, presupuestos, costos, facturas, pagos, cambios, reportes.
- **Cliente**: consulta de avances, costos, facturas, pagos; registra solicitudes de cambio.

## Puesta en marcha
```bash
git clone <url-del-repo> && cd sigecfis
bash scripts/init.sh          # solo la primera vez (genera backend y frontend)
# edita .env con tus contraseñas
docker compose up --build
```
- API: http://localhost:8000
- Frontend: http://localhost:5173
- phpMyAdmin: http://localhost:8081

## Estructura
```
sigecfis/
├── backend/        # Laravel (API REST)
├── frontend/       # React
├── docs/           # schema.sql (modelo de datos), PROMPTS.md
├── scripts/init.sh
└── docker-compose.yml
```

## Nota de seguridad
Los clientes envían solicitudes **solo desde su cuenta** en el sistema (no por Gmail/WhatsApp).

## Equipo
Aldaco García Jan Irvin · Castro López Miguel Ángel · Cortés Terán Andrea de la Paz ·
Pérez Linares Erick · Ramírez González Fátima
