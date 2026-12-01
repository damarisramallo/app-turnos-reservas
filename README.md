# Sistema de Turnos y Reservas

Plataforma de gestión de turnos y reservas para gimnasios, boxes de CrossFit, estudios de entrenamiento funcional, academias y cualquier establecimiento que trabaje con clases de cupo limitado.

Consta de dos módulos:

- **App del alumno** (responsive / PWA): registro, agenda, reservas, cancelaciones, lista de espera, plan y perfil.
- **Panel de administración**: alumnos, agenda, profesores, planes y membresías, asistencia, reglas de reserva, reportes y auditoría.

Está diseñado **multiestablecimiento desde el inicio**, pensando en una futura comercialización como SaaS por suscripción.

> **Estado:** en etapa de especificación y arranque. La especificación completa vive en [`docs/SRS.md`](docs/SRS.md).

---

## Tabla de contenidos

1. [Funcionalidades](#funcionalidades)
2. [Stack tecnológico](#stack-tecnológico)
3. [Decisiones de arquitectura](#decisiones-de-arquitectura)
4. [Requisitos previos](#requisitos-previos)
5. [Instalación local](#instalación-local)
6. [Variables de entorno](#variables-de-entorno)
7. [Comandos útiles](#comandos-útiles)
8. [Estructura del proyecto](#estructura-del-proyecto)
9. [Roles](#roles)
10. [Testing](#testing)
11. [Flujo de trabajo con Git](#flujo-de-trabajo-con-git)
12. [Hoja de ruta](#hoja-de-ruta)
13. [Documentación](#documentación)
14. [Decisiones abiertas](#decisiones-abiertas)

---

## Funcionalidades

El alcance se divide en fases. El detalle de cada requisito (RF, RN, RNF, CA) está en el SRS.

### Fase 1 — Núcleo (MVP)

- Registro, login, verificación de email y recuperación de contraseña.
- Gestión de alumnos (alta, búsqueda, ficha, activar/suspender, observaciones internas).
- Actividades, sedes y profesores.
- Agenda: sesiones individuales y plantillas recurrentes, con edición de «solo esta clase» o «esta y las futuras».
- Planes, membresías y libro de movimientos de créditos; registro manual de pagos.
- Motor de reservas: validaciones, control de cupo sin sobreventa, cancelación con plazo configurable, lista de espera y asistencia manual.
- Reglas de reserva configurables desde el panel.
- Auditoría de operaciones críticas.
- Dashboard del admin y pantallas principales de la app del alumno.

### Fase 2

Notificaciones automáticas, turnos fijos, penalizaciones, check-in por QR, reportes y comunicados.

### Fase 3

Chat, importación masiva de alumnos, login con Google, facturación SaaS.

---

## Stack tecnológico

| Capa | Tecnología |
|---|---|
| Backend | Laravel (última versión estable) |
| Base de datos | PostgreSQL |
| Frontend | Por definir (ver [Decisiones abiertas](#decisiones-abiertas)) |
| Colas y tareas programadas | Laravel Queue + Scheduler |
| Roles y permisos | `spatie/laravel-permission` |
| Autenticación | Laravel Fortify o Breeze (+ Socialite para Google en F3) |
| Tests | Pest / PHPUnit |
| Calidad de código | Laravel Pint, Larastan |
| Control de versiones | Git |
| Desarrollo asistido | OpenCode |

---

## Decisiones de arquitectura

| Tema | Decisión |
|---|---|
| **Multitenancy** | Una sola base de datos; columna `establishment_id` en todas las tablas de negocio con *global scope*. Las sedes (`venues`) pertenecen a un establecimiento. |
| **Concurrencia** | Transacción + `SELECT ... FOR UPDATE` sobre la sesión + índice único parcial `(class_session_id, user_id)` para reservas activas. Nunca se confía solo en validaciones de aplicación. |
| **Agenda** | Las plantillas recurrentes **generan** sesiones concretas en un horizonte móvil. Las reservas siempre apuntan a una sesión concreta. |
| **Créditos** | Libro de movimientos (`grant`, `consume`, `refund`, `adjust`, `expire`). El saldo es la suma, no un campo editable. |
| **Tiempo** | UTC en base de datos; zona horaria por establecimiento (por defecto `America/Argentina/Buenos_Aires`). |
| **Borrado** | Borrado lógico o desactivación; no se eliminan alumnos con historial. |
| **Auditoría** | Tabla `audit_logs` con valores anteriores y posteriores. |
| **Lógica del motor** | En acciones/servicios (`BookClass`, `CancelReservation`, `PromoteWaitlist`), no en controladores. |

---

## Requisitos previos

- PHP compatible con la versión de Laravel elegida, con extensiones `pdo_pgsql`, `mbstring`, `intl`, `bcmath`
- Composer
- PostgreSQL 15 o superior (con extensión `btree_gist`)
- Node.js y npm (si el frontend usa Vite)
- Git

---

## Instalación local

```bash
# 1. Clonar el repositorio
git clone <URL_DEL_REPO> turnos-reservas
cd turnos-reservas

# 2. Instalar dependencias
composer install
npm install

# 3. Configurar entorno
cp .env.example .env
php artisan key:generate

# 4. Crear la base de datos en PostgreSQL y completar el .env
#    (ver sección de variables de entorno)

# 5. Migrar y cargar datos de ejemplo
php artisan migrate --seed

# 6. Levantar el entorno de desarrollo
php artisan serve
npm run dev
```

Para procesar notificaciones y tareas programadas en local, en terminales aparte:

```bash
php artisan queue:work
php artisan schedule:work
```

---

## Variables de entorno

Variables principales (ver `.env.example` para la lista completa):

```env
APP_NAME="Turnos y Reservas"
APP_URL=http://localhost:8000
APP_TIMEZONE=UTC

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=turnos_reservas
DB_USERNAME=
DB_PASSWORD=

QUEUE_CONNECTION=database
MAIL_MAILER=log

# Fase 3
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
```

> No subir nunca el archivo `.env` al repositorio.

---

## Comandos útiles

| Comando | Descripción |
|---|---|
| `php artisan migrate:fresh --seed` | Reconstruye la base con datos de ejemplo |
| `php artisan test` | Ejecuta la suite de tests |
| `./vendor/bin/pint` | Formatea el código |
| `./vendor/bin/phpstan analyse` | Análisis estático (Larastan) |
| `php artisan sessions:generate` | Genera sesiones desde plantillas recurrentes *(a implementar)* |
| `php artisan waitlist:expire` | Expira ofertas de lista de espera vencidas *(a implementar)* |

---

## Estructura del proyecto

Estructura propuesta; se ajusta a medida que avanza el desarrollo.

```text
app/
├── Actions/            # Casos de uso del motor (BookClass, CancelReservation, ...)
├── Models/             # Modelos Eloquent con scope de establecimiento
├── Policies/           # Autorización por rol y establecimiento
├── Enums/              # Estados de reserva, membresía, sesión, etc.
├── Jobs/               # Notificaciones, promoción de lista de espera
├── Console/Commands/   # Generación de sesiones, expiraciones
└── Http/               # Controladores finos, requests y recursos
database/
├── migrations/
├── factories/
└── seeders/
docs/
├── SRS.md              # Especificación de requisitos
└── ...                 # Diagramas, decisiones (ADR), guías
tests/
├── Feature/            # Flujos completos: reservar, cancelar, lista de espera
├── Unit/               # Reglas de negocio puntuales
└── Concurrency/        # Pruebas de concurrencia sobre cupos
```

---

## Roles

| Rol | Alcance |
|---|---|
| **Superadministrador** | Acceso completo; gestiona establecimientos |
| **Administrador** | Gestión general de su establecimiento |
| **Recepcionista** | Alumnos, reservas y asistencia |
| **Profesor** | Sus clases, alumnos y asistencia |
| **Alumno** | Sus reservas, perfil y membresía |

Los permisos de cada rol son configurables por establecimiento. La matriz por defecto está en el SRS.

---

## Testing

- Las reglas críticas se prueban **antes** que las pantallas: concurrencia sobre el último cupo, saldo de créditos, ventanas de cancelación, lista de espera y aislamiento entre establecimientos.
- Objetivo: cobertura de las acciones del motor ≥ 85 %.
- Los criterios de aceptación (`CA-xxx`) del SRS se traducen a tests con el ID en el nombre, por ejemplo: `it('CA-030: solo una reserva queda confirmada con un cupo libre')`.

```bash
php artisan test
php artisan test --filter=Concurrency
```

---

## Flujo de trabajo con Git

- Rama principal: `main` (estable). Desarrollo en ramas por módulo o tarea: `feature/reservas-motor`, `fix/cancelacion-tardia`.
- Commits en formato convencional, referenciando el requisito:

```text
feat(RF-080): reservar clase con validación de cupo
fix(RN-07): aplicar regla de cancelación tardía
test(CA-030): prueba de concurrencia sobre último cupo
docs: actualizar modelo de datos
```

- Cambios pequeños y revisables; los tests y el formateo deben pasar antes de integrar.

---

## Hoja de ruta

Orden de construcción de la Fase 1:

1. Base del proyecto: multitenancy, autenticación y roles.
2. Alumnos.
3. Actividades, sedes y profesores.
4. Agenda: plantillas y generación de sesiones.
5. Planes, membresías y libro de créditos.
6. **Motor de reservas.**
7. Cancelación y lista de espera.
8. Asistencia manual.
9. Auditoría.
10. Panel de administración y app del alumno.

---

## Documentación

- [`docs/SRS.md`](docs/SRS.md): especificación de requisitos (RF, RNF, reglas de negocio, flujos, modelo de datos y criterios de aceptación).
- Decisiones de arquitectura posteriores se documentan en `docs/adr/`.

---

## Decisiones abiertas

- **Frontend:** a definir (por ejemplo Livewire o Inertia + Vue).
- **Notificaciones:** proveedor de email y, eventualmente, WhatsApp.
- **Check-in QR (F2):** QR personal por reserva o QR fijo por sede.
- **Hosting y despliegue.**
- **Licencia y modelo de comercialización.**

---

## Licencia

Por definir.
# app-turnos-reservas
