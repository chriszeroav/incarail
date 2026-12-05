# Inca Rail · Prueba técnica Senior Full Stack

Plataforma interna para consultar ligas, equipos y jugadores de fútbol a partir de
[football-data.org](https://www.football-data.org). Guarda una copia propia de los datos y controla
el acceso con roles y permisos.

- **Backend:** API REST en Laravel 13 (PHP 8.5) con Passport, Spatie Permission y PostgreSQL 18.
- **Frontend:** SPA en Vue 3 + TypeScript con Vue Router, Pinia, CASL y Tailwind CSS.

## Índice
1. [Cómo ejecutar el proyecto](#cómo-ejecutar-el-proyecto)
2. [Usuarios de prueba](#usuarios-de-prueba)
3. [Arquitectura](#arquitectura)
4. [Manejo del límite de 10 peticiones por minuto](#manejo-del-límite-de-10-peticiones-por-minuto)
5. [Decisiones técnicas](#decisiones-técnicas)
6. [Endpoints](#endpoints)
7. [Supuestos](#supuestos)
8. [Qué quedó pendiente y cómo lo haría](#qué-quedó-pendiente-y-cómo-lo-haría)

---

## Cómo ejecutar el proyecto

Necesitas un **token gratuito de football-data.org**: https://www.football-data.org/client/register

### Opción A · Docker (recomendada)
Solo necesitas **Docker**.

**1.** Copia el archivo de variables en la raíz del repositorio:
```bash
cp .env.example .env            # en PowerShell: Copy-Item .env.example .env
```

**2.** Edita `.env` y coloca tu token:
```dotenv
DB_DATABASE=incarail
DB_USERNAME=postgres
DB_PASSWORD=postgres
DB_PORT=5432
FOOTBALL_DATA_TOKEN=tu_token
```

**3.** Levanta todo:
```bash
docker compose up -d --build
```

| Servicio | URL |
|---|---|
| SPA | http://localhost:5173 |
| API | http://localhost:8000/api |
| PostgreSQL | `localhost:5432` |

Al arrancar, el contenedor de la API genera la `APP_KEY` y las llaves de Passport, ejecuta las
migraciones y carga los roles, los permisos, el client de Passport y los usuarios de prueba.
**No hay pasos adicionales.**

> Con Docker solo necesitas el `.env` de la raíz: el compose pasa sus valores a todos los
> contenedores. Los `.env` de `backend/` y `frontend/` se usan únicamente en la instalación manual.

Para ver los logs de la API: `docker compose logs -f api`. Si los puertos `5432`, `8000` o `5173`
están ocupados, libéralos antes de levantar los contenedores.

### Opción B · Instalación manual
Requisitos: PHP 8.5 (con `pdo_pgsql`, `pgsql`, `sodium`, `openssl`, `mbstring`, `curl`, `fileinfo`,
`zip`), Composer 2, Node.js 24 y Docker (solo para PostgreSQL).

**1. Base de datos**
```bash
cp .env.example .env            # y completa las credenciales
docker compose up -d db
```

**2. Backend**
```bash
cd backend
cp .env.example .env            # mismas credenciales DB_* que el .env de la raíz + FOOTBALL_DATA_TOKEN
composer install
php artisan key:generate
php artisan passport:keys
php artisan migrate --seed
php artisan serve
```

**3. Frontend** (en otra terminal)
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

> **Windows con PHP instalado desde el zip oficial:** PHP no trae certificados raíz, y las llamadas
> HTTPS a football-data fallan con un 503. Descarga [cacert.pem](https://curl.se/ca/cacert.pem) y
> configúralo en `php.ini`:
> ```ini
> curl.cainfo = "C:\php\extras\ssl\cacert.pem"
> openssl.cafile = "C:\php\extras\ssl\cacert.pem"
> ```

### Variables de entorno

| Variable | Descripción | Valor por defecto |
|---|---|---|
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT` | Conexión a PostgreSQL | `incarail`, `postgres`, `postgres`, `5432` |
| `FOOTBALL_DATA_TOKEN` | Token personal de football-data.org | **Obligatorio**, no se versiona |
| `FOOTBALL_DATA_BASE_URL` | URL de la API externa | `https://api.football-data.org/v4` |
| `FOOTBALL_DATA_RATE_LIMIT` | Máximo de peticiones por minuto a football-data | `10` |
| `FOOTBALL_DATA_TIMEOUT` | Timeout por petición, en segundos | `10` |
| `FOOTBALL_DATA_CACHE_TTL_HOURS` | Horas que se consideran frescos los datos guardados | `24` |
| `VITE_API_URL` (frontend) | URL base de la API | `http://localhost:8000/api` |

---

## Usuarios de prueba

| Rol | Correo | Contraseña | Puede |
|---|---|---|---|
| `admin` | `admin@incarail.test` | `password` | Todo: consultar e importar ligas, ver equipos y jugadores, y gestionar usuarios |
| `viewer` | `viewer@incarail.test` | `password` | Solo consulta: ligas ya importadas, equipos y jugadores |

---

## Arquitectura

![Arquitectura](docs/architecture.png)

El diagrama sigue una consulta de principio a fin (puntos numerados):

1. La SPA envía la petición con `Authorization: Bearer {token}`.
2. **Passport** valida el token contra la base de datos.
3. **Spatie** verifica que el rol tenga el permiso de la ruta (403 si no lo tiene).
4. El **Service** busca en PostgreSQL. Si el dato está guardado y tiene menos de 24 horas, responde directo.
5. Si no está, `FootballDataClient` lo pide a football-data, pasando antes por el **rate limiter**.
6. Lo guarda en PostgreSQL (*upsert*). Las siguientes consultas ya se responden desde la base.
7. La API responde JSON a la SPA.

---

## Manejo del límite de 10 peticiones por minuto

El objetivo es que **la API nunca se caiga por el límite** y que **lo guardado se pueda consultar
aunque football-data no esté disponible**.

1. **Primero la base de datos.** `GET /team`, `GET /team/{id}` y `GET /players` solo leen PostgreSQL
   y nunca llaman a football-data.
2. **La base como caché con vencimiento.** `GET /competitions` y `GET /competitions/{id}` solo
   consultan football-data si los datos guardados tienen más de 24 horas (configurable).
3. **Una petición por importación.** `GET /v4/competitions/{id}/teams` devuelve los equipos con sus
   plantillas, así que importar una liga completa cuesta **1** petición, no 1 + N.
4. **Limitador propio antes de cada llamada.** `FootballDataClient` lleva un contador con el
   `RateLimiter` de Laravel, compartido entre todas las peticiones y los usuarios. Si ya hay 10
   llamadas en la ventana de 60 segundos, **no llama**: responde `429` con `Retry-After`. Así no
   gastamos cupo ni arriesgamos un bloqueo.
5. **Respaldo.** Si football-data falla (503) o no hay cupo (429) pero los datos ya existen, se
   devuelven los guardados. El error solo llega al usuario si no hay nada guardado.
6. **Importar es un permiso aparte.** Solo quien tiene `competitions.import` dispara llamadas
   externas. El rol de consulta ve lo que ya está importado.
7. **En la SPA,** el 429 y el 503 se muestran con mensajes claros (en el 429, con los segundos de espera).

**Cómo probarlo:** pon `FOOTBALL_DATA_RATE_LIMIT=1` en el `.env`, reinicia la API e importa dos
ligas distintas seguidas. La segunda responde 429 con `Retry-After`, y `/team` y `/players` siguen
funcionando con normalidad.

**Caché:** la base de datos actúa como caché persistente con TTL de 24 horas, y la caché de Laravel
(`CACHE_STORE=database`) guarda el contador del limitador. En producción usaría Redis para ambos.

**Por qué no una cola:** con 1 petición por importación y el caché de 24 horas, el cupo alcanza de
sobra para el uso esperado, y una respuesta síncrona es más simple para el usuario. Si el volumen
creciera, usaría un Job en cola con el middleware `RateLimited` (ver pendientes).

---

## Decisiones técnicas

### Arquitectura: capas de Laravel con servicios
| Opción | Por qué sí / por qué no |
|---|---|
| Hexagonal (puertos y adaptadores) | Aísla el dominio, pero para 5 endpoints y un solo proveedor externo agrega interfaces sin un beneficio real |
| Clean Architecture (casos de uso) | Mismo problema: más archivos que lógica para este alcance |
| **Capas de Laravel + servicios** ✅ | Simple e idiomática: controladores delgados, lógica en servicios, validación con Form Requests, salida con Resources e integración externa aislada en una sola clase |

`FootballDataClient` ya cumple el rol de adaptador: migrar a hexagonal sería extraer una interfaz.
Separé la **escritura** (`CompetitionSyncService`, que importa) de la **lectura** (`TeamService`,
`PlayerService`), una forma ligera de CQRS donde aporta claridad.

### Autenticación (Passport)
- Login con correo y contraseña que devuelve un *personal access token*. El logout lo revoca.
- **Los tokens vencen a las 8 horas,** una jornada laboral para una herramienta interna. Un
  vencimiento corto exigiría *refresh tokens*. El logout y la desactivación de un usuario revocan sus
  tokens al instante.
- Contraseñas con hash (bcrypt), login limitado a 5 intentos por minuto y el mismo mensaje para
  «correo inexistente» y «contraseña incorrecta».

### Roles y permisos
- [`spatie/laravel-permission`](https://spatie.be/docs/laravel-permission), basado en Eloquent y migraciones.
- Los permisos tienen la forma `recurso.acción` y están centralizados en el enum `App\Enums\Permission`.
- **El servidor decide:** cada ruta tiene su middleware `permission:*`.
- Login y `/auth/me` devuelven las reglas en formato **CASL** (`[{ action, subject }]`), que la SPA
  usa en rutas, menú y botones.
- Un usuario no puede desactivarse ni cambiar su propio rol. Al desactivar a un usuario se revocan
  sus tokens.

### Errores
Todas las respuestas de error tienen el mismo formato, generado en un único lugar
(`App\Exceptions\ApiExceptionRenderer`). Nunca se expone el *stack trace*.
```json
{ "message": "El equipo no existe.", "code": "not_found" }
```

| Código | Cuándo | `code` |
|---|---|---|
| 401 | Sin token, token vencido o credenciales inválidas | `unauthenticated` |
| 403 | Sin permiso o usuario desactivado | `forbidden` |
| 404 | Recurso inexistente | `not_found` |
| 422 | Datos inválidos (incluye `errors` por campo) | `validation_error` |
| 429 | Límite de football-data o de intentos de login | `football_data_rate_limited` / `too_many_requests` |
| 503 | football-data no disponible | `football_data_unavailable` |

### Frontend
- Composition API con `<script setup>`, TypeScript, Pinia, Vue Router con *lazy loading* y CASL.
- **Tailwind con componentes propios** (`src/components/ui`) en lugar de Vuetify, para tener control
  total del diseño y un bundle liviano. Se reutilizan en todas las pantallas.
- Axios con interceptores: agrega el token y, ante un 401, cierra la sesión y redirige al login con
  el mensaje «Tu sesión expiró».
- El token vive en `localStorage` para sobrevivir a una recarga. El riesgo ante XSS se mitiga con el
  vencimiento de 8 horas y la revocación en el servidor. En producción evaluaría cookies `httpOnly`.

### Docker
`compose.yml` levanta tres servicios: `db` (PostgreSQL 18), `api` (PHP 8.5 con `artisan serve`) y
`web` (build de Vite servido con Nginx). La API espera a que la base esté *healthy* antes de migrar.

---

## Endpoints

Todos bajo `/api` y, salvo el login, con `Authorization: Bearer {token}`.

| Método | Ruta | Permiso | Descripción |
|---|---|---|---|
| POST | `/auth/login` | — | Token, usuario, roles y reglas CASL |
| POST | `/auth/logout` | sesión | Revoca el token |
| GET | `/auth/me` | sesión | Usuario autenticado con roles y reglas CASL |
| GET | `/competitions` | `competitions.view` | Todas las ligas |
| GET | `/competitions/{id}` | `competitions.view` | Detalle de una liga (ID o código). Importa si el usuario tiene `competitions.import` |
| GET | `/team` | `teams.view` | Equipos guardados (paginado; `search`, `competition_id`) |
| GET | `/team/{id}` | `teams.view` | Detalle de un equipo con su plantilla |
| GET | `/players` | `players.view` | Jugadores guardados (paginado; `search`, `team_id`, `position`) |
| GET | `/users` | `users.view` | Usuarios (paginado, con búsqueda) |
| POST | `/users` | `users.manage` | Crear un usuario con su rol |
| PUT | `/users/{id}` | `users.manage` | Editar un usuario y su rol |
| PATCH | `/users/{id}/status` | `users.manage` | Activar o desactivar (revoca sus tokens) |
| GET | `/roles` | `roles.view` | Roles con sus permisos |

---

## Supuestos

- Las rutas se respetan tal como las pide el enunciado, bajo el prefijo `/api` que Laravel usa para APIs.
- `/competitions/{id}` acepta el ID de football-data (`2021`) o el código (`PL`).
- Importar es un permiso distinto de consultar, porque escribe en la base y consume cupo externo.
- **Número de camiseta:** se guarda si football-data lo envía. El plan gratuito no lo incluye en las
  plantillas, así que la columna es *nullable* y la SPA muestra «—».
- Un rol por usuario. Los usuarios se desactivan, no se eliminan.
- ✏️ «Gestionar roles y permisos» se interpretó como asignar roles a los usuarios y consultar los
  permisos de cada rol. La edición de roles queda como pendiente.
- Los datos se consideran frescos durante 24 horas.

## Qué quedó pendiente y cómo lo haría

- **Pruebas automáticas:** integración con `Http::fake()` para `CompetitionSyncService` (sin
  duplicados, respaldo ante 503, 429 del limitador), permisos por rol en cada endpoint, unitarias de
  `CaslRules`. Vitest para el store de auth y el guard.
- **Integración continua:** GitHub Actions con `pint --test`, `php artisan test`, `npm run lint`,
  `npm run type-check` y `npm run build`.
- **Docker para producción:** reemplazar `artisan serve` por Nginx + PHP-FPM.
- **Importación en segundo plano:** un Job `ImportCompetitionJob` con `RateLimited`, un evento
  `CompetitionImported` y una respuesta `202 Accepted`.
- **Edición de roles:** `GET /permissions` y `POST/PUT /roles`, con su pantalla.
- **Caché en el frontend:** TanStack Query para no repetir consultas al volver a un filtro, e
  invalidar la caché al importar una liga.
- **Sesión:** tokens cortos con *refresh token* (OAuth con PKCE) y cookies `httpOnly`.