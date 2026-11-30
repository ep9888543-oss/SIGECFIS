# Prompts para construir SIGECFIS con IA

## 0. Contexto base (pégalo SIEMPRE al inicio de cada conversación nueva)
```
Estoy desarrollando SIGECFIS, un Sistema de Gestión y Control Financiero de Proyectos de Software
(proyecto escolar, materia Aplicaciones Web Back End).
Stack obligatorio: Laravel 11 (API REST) + MariaDB 11 (Eloquent, migraciones) + React (Vite),
todo dockerizado con docker-compose y documentado en README de GitHub.
Roles: admin (usuarios, roles, auditoría global), gestor (proyectos, presupuestos, costos,
facturas, pagos, cambios, reportes), cliente (solo consulta sus proyectos y registra solicitudes
de cambio desde su cuenta; NO se usa Gmail ni WhatsApp).
Plus: "Radar Inteligente" que detecta riesgos financieros (gastos > presupuesto, pagos pendientes,
desviación de tiempo, cambios sin cotizar) y genera alertas con recomendaciones; además auditoría
por cliente y por proyecto.
Tablas: users, clients, projects, technologies, project_technologies, project_members,
extra_cost_percentages, expenses, invoices, payments, change_requests, budget_changes,
risk_alerts, audit_logs (esquema en docs/schema.sql).
Ya tengo creado el repo con docker-compose.yml, backend/ (Laravel) y frontend/ (React).
Responde con código completo por archivo, indicando la ruta de cada uno, sin explicaciones largas.
```

## 1. Conexión a MariaDB y configuración de Laravel
```
Configura Laravel 11 para usar MariaDB (DB_CONNECTION=mariadb, host `mariadb` del docker-compose):
revisa config/database.php y .env, y crea una ruta /api/health que verifique la conexión a la BD.
```

## 2. Autenticación y roles
```
Implementa autenticación por token con Laravel Sanctum sobre MariaDB: registro (solo admin),
login, logout y /api/me. Crea un middleware `role:admin,gestor,cliente` y un seeder que cree un
usuario de cada rol. El usuario cliente debe tener client_id.
```

## 3. Migraciones, modelos y seeders
```
A partir de este esquema SQL (docs/schema.sql) crea las migraciones de Laravel en orden correcto
(con llaves foráneas e índices), los modelos Eloquent con $fillable, casts y relaciones
(hasMany, belongsTo, belongsToMany), y factories/seeders con datos de prueba.
[pega docs/schema.sql]
```

## 4. CRUD de clientes y proyectos
```
Crea ControllerS, FormRequests, API Resources y rutas para clients y projects.
Reglas: solo gestor/admin crean y editan; el cliente solo ve proyectos con su client_id.
Un proyecto incluye equipo, tecnologías, tarifas por hora y presupuesto inicial con porcentajes
de costos adicionales. Calcula budget_current = budget_initial + (budget_initial * suma de porcentajes de extra_cost_percentages).
```

## 5. Costos, facturas, anticipos y pagos
```
Crea endpoints para expenses, invoices y payments por proyecto. Agrega un endpoint
GET /api/projects/{id}/financial-summary que devuelva: presupuesto actual, total gastado,
total facturado, total pagado, anticipos, saldo por cobrar y % del presupuesto consumido,
usando consultas SQL con SUM/GROUP BY (Eloquent o Query Builder).
```

## 6. Solicitudes de cambio y cambios de presupuesto
```
Implementa el flujo: el cliente crea change_requests desde su cuenta; el gestor las revisa,
las aprueba/rechaza con justificación y, si aprueba, se crea un registro en budget_changes y
se actualiza projects.budget_current dentro de DB::transaction. El cliente puede consultar solo los
cambios aprobados.
```

## 7. Radar Inteligente (el plus)
```
Crea un servicio RadarService que analice un proyecto y genere risk_alerts con severidad y
recomendación para: (1) gastos > 80% / 100% del presupuesto, (2) facturas vencidas o pagos
pendientes del cliente, (3) avance < tiempo transcurrido, (4) solicitudes de cambio aprobadas
sin actualizar presupuesto. Ejecútalo con un Job programado (scheduler) y también tras cada
nuevo gasto/pago/cambio. Incluye endpoints para listar y resolver alertas, y pruebas unitarias.
```

## 8. Auditoría
```
Implementa auditoría automática con un trait/observer que registre en audit_logs cada
create/update/delete de los modelos clave (before/after, usuario, IP) con scope cliente o
proyecto. Endpoints: GET /api/audit/clients/{id} y GET /api/audit/projects/{id} con filtros
por fecha, usuario y acción, y paginación. Solo admin y gestor.
```

## 9. Reportes
```
Crea reportes de costos por proyecto y de auditoría, exportables a PDF y CSV
(barryvdh/laravel-dompdf). El cliente solo accede a los reportes marcados como autorizados.
```

## 10. Frontend: base y login
```
En React (Vite) con react-router-dom y axios: crea la estructura (pages, components, services,
context), AuthContext con login/logout y token, rutas protegidas por rol y layout con menú que
cambie según el rol. API base: import.meta.env.VITE_API_URL.
```

## 11. Frontend: vistas del gestor
```
Crea las pantallas del gestor: lista y formulario de proyectos (equipo, tecnologías, tarifas,
presupuesto), detalle del proyecto con pestañas (Resumen financiero, Gastos, Facturas, Pagos,
Cambios, Alertas del Radar, Auditoría) y gráficas con recharts (presupuesto vs gastado).
```

## 12. Frontend: vistas del cliente y del admin
```
Crea el portal del cliente (mis proyectos, avance, presupuesto, facturas, pagos, reportes y
formulario para registrar solicitudes de cambio) y el panel admin (usuarios, roles, auditoría
global). Diseño limpio y responsive.
```

## 13. Docker y README final
```
Revisa mi docker-compose.yml y Dockerfiles para dejar el proyecto levantando con un solo
`docker compose up --build` (healthchecks, depends_on, volúmenes). Mejora el README con
instalación, variables de entorno, usuarios de prueba, endpoints principales y capturas.
```

## 14. Pruebas y depuración
```
Genera pruebas Feature de Laravel para [módulo] cubriendo permisos por rol y casos de error.
Si algo falla, pega el error completo + el archivo involucrado y pide: "explica la causa y dame el fix".
```

## Consejos
- Pide **un módulo por conversación** y pega siempre el prompt 0.
- Pega `schema.sql` cuando el módulo toque la base.
- Prueba cada módulo antes de pasar al siguiente y haz commit en Git.
