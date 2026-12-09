# unidad3-saas-hoteles

SaaS de **reservas de hotel** multitenant (Unidad 3 — caso práctico), construido sobre el demo del curso:
**Laravel 13 + PostgreSQL 16 + Laravel Breeze (Blade) + Tailwind CSS v4**, todo dockerizado.
Cada hotel es un tenant: comparte la plataforma pero nunca ve los datos de otro hotel.

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (`php:8.4-cli-alpine`) |
| Base de datos | PostgreSQL 16 (`postgres:16-alpine`) |
| Autenticación | Laravel Breeze — stack Blade + Alpine.js |
| CSS | Tailwind CSS v4 (`@tailwindcss/vite`) |
| Frontend build | Vite 8 + Node 22 |

## Requisitos previos

- **Docker Desktop** (o Docker Engine + plugin `docker compose`) corriendo.
- No se necesita PHP, Composer ni Node instalados localmente.
- Puertos libres: `8000`, `5173`, `5432`.

## Instalación en un equipo nuevo

> Los comandos se ejecutan desde la raíz del proyecto (donde está `docker-compose.yml`).

### 1. Construir la imagen de la aplicación

```bash
docker compose build app
```

### 2. Instalar dependencias de PHP

`vendor/` es un **volumen de Docker** (filesystem nativo del contenedor, mucho más rápido que el bind mount de Windows). Siempre ejecutar:

```bash
docker compose run --rm -T app composer install
```

> La carpeta `src/vendor` del host queda "tapada" por el volumen: es solo referencia para el IDE y puede quedar desactualizada. Si el contenedor `app` falla con `Failed opening vendor/autoload.php`, correr el comando de arriba para poblar el volumen.

> **Windows:** si Composer falla con errores tipo `Could not delete ... vendor/composer/...` (problema conocido del bind mount), ejecutar dentro del filesystem del contenedor y copiar el resultado:
>
> ```bash
> docker compose run --rm -T app sh -c "mkdir -p /tmp/proj && cd /var/www/html && tar cf - --exclude=./node_modules . | tar xf - -C /tmp/proj && cd /tmp/proj && composer install --no-interaction && cp -a /tmp/proj/. /var/www/html/"
> ```

### 3. Configurar el entorno

Solo si falta `src/.env` (normalmente no va en el repo):

```bash
cp src/.env.example src/.env
```

Editar `src/.env` y asegurar el bloque de base de datos:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=saas_demo
DB_USERNAME=saas
DB_PASSWORD=secret
```

Generar la key de la aplicación:

```bash
docker compose run --rm -T app php artisan key:generate
```

### 4. Levantar los servicios

```bash
docker compose up -d
```

Esto inicia:

| Servicio | Puerto | Descripción |
|---|---|---|
| `app` | `8000` | `php artisan serve` |
| `vite` | `5173` | Dev server Vite (HMR). Corre `npm install` automáticamente al iniciar |
| `db` | `5432` | PostgreSQL (`saas_demo` / `saas` / `secret`) |

### 5. Ejecutar migraciones

```bash
docker compose exec -T app php artisan migrate
```

### 6. Verificar

- App: <http://localhost:8000>
- Registro: <http://localhost:8000/register>
- Dev server Vite: <http://localhost:5173>

### 7. Datos de demostración, cola y tareas programadas

```bash
docker compose exec -T app php artisan migrate:fresh --seed   # 2 hoteles, habitaciones, usuarios y reservas de ejemplo
docker compose exec -T app php artisan queue:work            # correos y comprobantes (dejar corriendo)
docker compose exec -T app php artisan schedule:work         # libera reservas sin pagar cada 5 min (dejar corriendo)
docker compose exec -T app php artisan reservas:expirar      # o ejecutarlo a mano
```

## API de reservas (caso práctico)

Backend transaccional multitenant para reservar habitaciones. Base: `http://localhost:8000/api`.
Todas las rutas salvo el login requieren `Authorization: Bearer <token>`.

| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| POST | `/auth/login` | — | Devuelve el JWT (claims `sub`, `tid` = hotel, `role`) |
| GET | `/auth/me` · POST `/auth/logout` | todos | Usuario actual · revoca el token |
| GET | `/tipos-habitacion` | todos | Tipos de habitación del hotel |
| GET | `/disponibilidad?check_in=&check_out=` | todos | Habitaciones libres por tipo y precio de la estadía |
| GET | `/habitaciones` | admin, recepcionista | Inventario físico |
| POST / PATCH | `/tipos-habitacion`, `/habitaciones` | admin | Alta / edición (p. ej. habitación en mantenimiento) |
| GET | `/reservas?status=&desde=` | todos | Listado (el huésped solo ve las suyas) |
| POST | `/reservas` | todos | Crea la reserva y asigna habitaciones. Header opcional `Idempotency-Key` |
| GET | `/reservas/{id}` | dueño o personal | Detalle con habitaciones e historial |
| POST | `/reservas/{id}/pago` | dueño o personal | Cobra (`card_token`: `tok_visa` aprueba, `tok_declined` rechaza) |
| PUT | `/reservas/{id}/estado` | personal; huésped solo cancela | `en_curso` (check-in), `finalizada` (check-out), `cancelada`, `confirmada` (pago en recepción) |

Usuarios del seeder (password `password`): `ana@andes.test` (admin), `rita@andes.test` (recepcionista),
`hugo@andes.test` y `paola@andes.test` (huéspedes), `pedro@pacifico.test` (admin del Hotel Pacífico),
`lucia@pacifico.test` (huésped del Pacífico).

La colección `postman/Reservas-Hotel-SaaS.postman_collection.json` recorre el flujo completo y los casos de error.
### Interfaz web (Reservia)

Cada hotel entra por su subdominio: `http://andes.localhost:8000` y `http://pacifico.localhost:8000`.
La barra superior muestra el hotel actual y el botón ☰ abre el menú lateral con las opciones según el rol.

| Ruta | Personal (admin / recepción) | Huésped |
|---|---|---|
| `/panel` | Panel del hotel: ingresos, huéspedes alojados, llegadas de hoy, ocupación, reservas por estado, agenda y ocupación por tipo | Mi panel: total gastado, próxima llegada, por pagar, últimas reservas |
| `/habitaciones` | Catálogo de tipos en tarjetas con disponibilidad por fechas; el admin agrega/edita tipos, agrega habitaciones y las pone en mantenimiento | Catálogo con disponibilidad y botón **Reservar** |
| `/reservas` | Tablero tipo kanban (Pendiente → Confirmada → En curso → Finalizada) con Registrar pago, Check-in, Check-out, Cancelar, botón **Liberar reservas vencidas** y tabla de canceladas | Mis reservas con **Pagar** y **Cancelar** |

`/dashboard` redirige a `/panel`.

Pruebas automáticas:

```bash
docker compose exec -T app php artisan test
```

Son 86 pruebas (API, servicio, concurrencia, aislamiento entre hoteles y pantallas web).

## Comandos útiles

```bash
# Estado de los servicios
docker compose ps

# Logs en tiempo real
docker compose logs -f app
docker compose logs -f vite

# Comandos artisan / composer / npm (siempre dentro del contenedor)
docker compose exec -T app php artisan <comando>
docker compose exec -T app composer <comando>
docker compose exec -T app npm <comando>

# Consola de PostgreSQL
docker compose exec -T db psql -U saas -d saas_demo

# Detener todo
docker compose down

# Detener y borrar datos (reset total: BD + node_modules)
docker compose down -v
```

> En Windows/Git Bash usar siempre el flag `-T` con `exec`/`run` para evitar el error `the input device is not a TTY`. Para sesiones interactivas (`tinker`, `bash`), omitir `-T`.

## Estructura

```
unidad3-saas-demo/
├── docker-compose.yml      # servicios app / vite / db
├── docker/app/Dockerfile   # PHP 8.4 + extensiones pgsql + Node
├── src/                    # aplicación Laravel 13
├── postman/                # colección de la API de reservas
├── evidencias/             # resultados de pruebas, API y concurrencia
├── requerimientos.md       # checklist de requisitos (fuente de verdad del avance)
├── .windsurfrules          # reglas del proyecto
└── README.md
```

## Troubleshooting

| Problema | Solución |
|---|---|
| Página sin estilos / errores CORS a `localhost:5173` | Verificar `server.origin` y `server.cors` en `src/vite.config.js` (ya configurados); hacer hard refresh (Ctrl+F5) |
| Composer falla sobre el bind mount (Windows) | Usar el workaround de `/tmp` del paso 2 |
| Puerto ocupado | Cambiar el mapeo en `docker-compose.yml` (`"8001:8000"`, etc.) |
| Cambios en archivos no disparan HMR | Ya configurado `watch.usePolling` (interval 1s) en `vite.config.js` (necesario en Windows) |
| App lenta (requests de varios segundos) | Ya mitigado: volumen nativo para `vendor/`, opcache habilitado, `PHP_CLI_SERVER_WORKERS=4`. Si aún es lento, activar **VirtioFS** en Docker Desktop → Settings → General → file sharing |
| `Failed opening vendor/autoload.php` | El volumen `vendor` está vacío → `docker compose run --rm -T app composer install` |
| `Nothing to migrate` | Las migraciones ya corrieron; verificar tablas con `docker compose exec -T db psql -U saas -d saas_demo -c "\dt"` |
| Reset completo | `docker compose down -v && docker compose up -d` y repetir pasos 5-6 |
