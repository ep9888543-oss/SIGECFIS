
## Ejecución con Docker

Requisitos: Docker y Docker Compose.

1. Clonar el repositorio:
   git clone https://github.com/ep9888543-oss/SIGECFIS.git
   cd SIGECFIS
2. Crear el archivo de entorno del backend:
   cp backend/.env.example backend/.env
3. Levantar los servicios (backend, frontend y MongoDB):
   docker compose up -d --build
4. Crear el usuario administrador:
   docker compose exec -e SIGECFIS_ADMIN_EMAIL=admin@sigecfis.com -e SIGECFIS_ADMIN_PASSWORD='Admin12345!' backend php artisan db:seed --class=AdminUserSeeder
5. Abrir el sistema en http://localhost:5175 (API en http://localhost:8010/api).

### Pruebas

docker compose exec backend php artisan test

### Apagar

docker compose down
