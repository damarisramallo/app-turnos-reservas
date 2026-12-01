# Plan — Spec 001: Alta de establecimientos, sedes y vínculos

## 1. Alcance y punto de partida

Implementar solo las altas de la spec 001: establecimientos, sedes y vínculos. No se implementan pantallas, autenticación de operador, roles, auditoría, aislamiento por establecimiento ni ciclo de vida; esos temas pertenecen a las specs 002 a 005.

Punto de partida detectado:

- Laravel 13.43, PHP 8.3.
- La suite actual usa PHPUnit, pero la spec exige Pest. `vendor/bin/pest` no existe y `composer.json` no incluye Pest.
- `phpunit.xml` usa SQLite en memoria. La concurrencia real de PostgreSQL no se puede verificar con SQLite.
- El operador de F1 es quien ejecuta comandos de consola; no hay usuario operador en base de datos.

## 2. Archivos y responsabilidades

### Migraciones

- `database/migrations/<timestamp>_create_establishments_table.php`
  - Crea `establishments`.
- `database/migrations/<timestamp>_create_venues_table.php`
  - Crea `venues` con FK a `establishments`.
- `database/migrations/<timestamp>_create_establishment_user_table.php`
  - Crea la tabla de vínculos con FKs a `users` y `establishments`.

### Modelos y soporte

- `app/Enums/ActiveStatus.php`
  - Valores `active` e `inactive`, compartidos por establecimientos, sedes y vínculos.
- `app/Models/Concerns/HasPublicUuid.php`
  - Asigna `uuid` con `Str::uuid()` al crear el modelo si aún no lo tiene.
- `app/Models/Establishment.php`
  - Relaciones con sedes y vínculos.
- `app/Models/Venue.php`
  - Pertenece a un establecimiento.
- `app/Models/EstablishmentUser.php`
  - Modelo del vínculo; pertenece a usuario y establecimiento.

### Actions

- `app/Actions/Tenancy/CreateEstablishment.php`
- `app/Actions/Tenancy/CreateVenue.php`
- `app/Actions/Tenancy/LinkUserToEstablishment.php`

### Comandos de consola

- `app/Console/Commands/CreateEstablishmentCommand.php`
- `app/Console/Commands/CreateVenueCommand.php`
- `app/Console/Commands/LinkUserToEstablishmentCommand.php`

### Factories y tests

- `database/factories/EstablishmentFactory.php`
- `database/factories/VenueFactory.php`
- `database/factories/EstablishmentUserFactory.php`
- `tests/Unit/Tenancy/NameNormalizationTest.php`
- `tests/Feature/Tenancy/CreateEstablishmentCommandTest.php`
- `tests/Feature/Tenancy/CreateVenueCommandTest.php`
- `tests/Feature/Tenancy/LinkUserToEstablishmentCommandTest.php`
- `tests/Feature/Tenancy/MassAssignmentTest.php`
- `tests/Feature/Tenancy/ConcurrentLinkTest.php`

## 3. Cambios de base de datos

### `establishments`

| Columna | Tipo | Restricciones |
| --- | --- | --- |
| `id` | bigint | PK |
| `uuid` | uuid/string 36 | único, no nulo |
| `name` | string 255 | no nulo |
| `name_normalized` | string 255 | único, no nulo |
| `timezone` | string 64 | no nulo, default `America/Argentina/Buenos_Aires` |
| `status` | string | no nulo, default `active` |
| `created_at`, `updated_at` | timestamps | |

`name_normalized` se calcula en la aplicación con `Str::squish(Str::lower($name))`: elimina espacios sobrantes y unifica mayúsculas, pero conserva los acentos. El índice único es la última defensa ante altas concurrentes.

### `venues`

| Columna | Tipo | Restricciones |
| --- | --- | --- |
| `id` | bigint | PK |
| `uuid` | uuid/string 36 | único, no nulo |
| `establishment_id` | FK | `RESTRICT`, no nulo |
| `name` | string 255 | no nulo |
| `status` | string | no nulo, default `active` |
| `created_at`, `updated_at` | timestamps | |

Índice por `establishment_id`.

### `establishment_user`

| Columna | Tipo | Restricciones |
| --- | --- | --- |
| `id` | bigint | PK |
| `establishment_id` | FK | `RESTRICT`, no nulo |
| `user_id` | FK | `RESTRICT`, no nulo |
| `status` | string | no nulo, default `active` |
| `created_at`, `updated_at` | timestamps | |

Restricciones:

- Único `(user_id, establishment_id)`.
- Índices `(user_id, status)` y `(establishment_id, status)`.

No se agrega `role` ni notas internas: pertenecen a la spec 004. No se agrega índice único parcial de vínculo activo: el modelo debe soportar varios vínculos a futuro y la regla de un solo vínculo activo se controla en la Action.

## 4. Actions y orden de ejecución

### `CreateEstablishment`

Firma propuesta:

```text
execute(string $name, ?string $timezone = null): Establishment
```

Responsabilidades:

1. Validar que el nombre no esté vacío y no supere 255 caracteres.
2. Normalizar el nombre.
3. Validar la zona horaria con `DateTimeZone`; si no se indica, usar `America/Argentina/Buenos_Aires`.
4. Rechazar si ya existe un establecimiento con el mismo `name_normalized`.
5. Crear el establecimiento activo, con UUID generado en el servidor.
6. Convertir una violación de unicidad de la base en un error de validación legible.

### `CreateVenue`

Firma propuesta:

```text
execute(string $establishmentUuid, string $name): Venue
```

Responsabilidades:

1. Resolver el establecimiento por UUID; si no existe, rechazar.
2. Validar que el nombre no esté vacío y no supere 255 caracteres.
3. Crear la sede activa con `establishment_id` asignado en el servidor y UUID público.
4. No permitir que el establecimiento se reciba desde datos masivos.

### `LinkUserToEstablishment`

Firma propuesta:

```text
execute(string $establishmentUuid, string $userEmail): EstablishmentUser
```

Responsabilidades:

1. Resolver el establecimiento por UUID y el usuario por email; si alguno no existe, rechazar.
2. Abrir una transacción.
3. Bloquear la fila del usuario con `lockForUpdate()` para serializar vínculos concurrentes.
4. Rechazar si ya existe un vínculo para ese usuario y establecimiento, esté activo o inactivo.
5. Rechazar si el usuario ya tiene un vínculo activo con otro establecimiento.
6. Crear el vínculo activo con `user_id`, `establishment_id` y `status` asignados en el servidor.
7. Convertir una violación de unicidad de la base en un error de validación legible.

En SQLite `lockForUpdate()` no bloquea; los tests secuenciales siguen siendo válidos. La prueba de concurrencia real se ejecuta contra PostgreSQL.

## 5. Algoritmo de normalización y validación

```text
normalizeName(name):
    if name is null or trim(name) is empty:
        reject "El nombre es obligatorio"
    if length(name) > 255:
        reject "El nombre no puede superar 255 caracteres"
    return lower(squish(name))

validateTimezone(timezone):
    if timezone is null or empty:
        return "America/Argentina/Buenos_Aires"
    try:
        new DateTimeZone(timezone)
        return timezone
    catch:
        reject "La zona horaria no es válida"
```

`Str::squish` elimina espacios al inicio y al final y convierte secuencias internas de espacios en un solo espacio. `Str::lower` no elimina acentos, por lo que `Box Ñandú` y `Box Nandu` siguen siendo nombres distintos.

## 6. Interfaz de consola

```bash
php artisan establishment:create "CrossFit Norte" --timezone=America/Argentina/Buenos_Aires
php artisan venue:create <establishment-uuid> "Sede Centro"
php artisan establishment:link-user <establishment-uuid> admin@example.com
```

Comportamiento:

- `--timezone` es opcional.
- Cada comando muestra el UUID público del registro creado.
- Los errores de validación se muestran como mensajes legibles y el comando termina con código distinto de cero.
- Los comandos no piden ni aceptan roles; el vínculo se crea activo.

## 7. Decisiones y alternativas descartadas

| Decisión | Alternativa descartada | Motivo |
| --- | --- | --- |
| Columna `name_normalized` con índice único | Índice funcional PostgreSQL sobre `lower(btrim(...))` | La suite usa SQLite; una columna normalizada funciona en ambos motores y mantiene la regla de negocio explícita. |
| Un solo vínculo activo controlado en la Action con bloqueo del usuario | Índice único parcial sobre vínculos activos | El modelo debe soportar varios vínculos a futuro; el índice parcial impediría ese escenario. |
| UUID generado en el servidor con trait | UUID generado por el cliente o autoincremental público | Evita exponer IDs secuenciales y no confía en datos de entrada. |
| Sin `role` en el vínculo | Incluir `role` ahora | Los roles y permisos pertenecen a la spec 004; incluirlo sería adelantar alcance. |
| Sin global scope en esta spec | Aplicar el scope ahora | El aislamiento y el establecimiento activo se implementan en la spec 002. |
| Pest como framework de tests | Mantener PHPUnit | La spec y la arquitectura exigen Pest; si no se instala, hay que cambiar la spec antes de implementar. |

## 8. Estrategia de tests con Pest

Tests primero, en rojo, y luego la implementación de cada tarea.

### Unitarios

- Normalización: mayúsculas, espacios al inicio/fin/repetidos, acentos distintos, nombre vacío y longitud máxima.

### Feature

- `CreateEstablishmentCommandTest`
  - Crea un establecimiento activo con UUID.
  - Aplica la zona horaria por defecto.
  - Rechaza nombre faltante y zona horaria inválida.
  - Rechaza nombre duplicado sin distinguir mayúsculas ni espacios.
  - Acepta nombres que solo difieren en acentos.
  - No acepta `uuid`, `name_normalized` ni `status` desde datos masivos.
- `CreateVenueCommandTest`
  - Crea una sede activa asociada al establecimiento.
  - Rechaza un establecimiento inexistente.
  - No acepta `establishment_id` ni `uuid` desde datos masivos.
- `LinkUserToEstablishmentCommandTest`
  - Crea un vínculo activo.
  - Rechaza el mismo par usuario-establecimiento.
  - Rechaza un segundo vínculo activo en otro establecimiento.
  - Rechaza usuario o establecimiento inexistente.
  - No acepta `user_id`, `establishment_id` ni `status` desde datos masivos.
- `MassAssignmentTest`
  - Verifica que los campos internos no son asignables en los tres modelos.
- `ConcurrentLinkTest`
  - Se ejecuta contra PostgreSQL y verifica que dos vínculos activos concurrentes para establecimientos distintos no prosperan.
  - En SQLite se marca como omitido con un mensaje explícito; no se simula una garantía que el motor no ofrece.

### Cierre

- `php artisan test` en verde.
- `./vendor/bin/pint` sin cambios pendientes.
- Actualizar `MEMORY.md` con el estado de la spec.

## 9. Cobertura de requisitos

| RF | Dónde se cubre |
| --- | --- |
| RF-1 | Migración/modelo de establecimiento, `CreateEstablishment`, comando `establishment:create`, tests de alta y UUID. |
| RF-2 | Validación de nombre y zona horaria en `CreateEstablishment` y tests del comando. |
| RF-3 | Valor por defecto de zona horaria en migración/Action y test correspondiente. |
| RF-4 | `name_normalized`, índice único, normalización y tests de duplicados. |
| RF-5 | Migración/modelo de sede, `CreateVenue`, comando `venue:create`, tests de alta y estado activo. |
| RF-6 | Resolución del establecimiento por UUID y tests de establecimiento inexistente. |
| RF-7 | Migración/modelo de vínculo, `LinkUserToEstablishment`, unique `(user_id, establishment_id)` y tests. |
| RF-8 | Verificación de vínculo activo en otro establecimiento dentro de la transacción y tests. |
| RF-9 | Los tres comandos de consola y sus tests de integración. |
| RF-10 | `$fillable` explícito/asignación directa y `MassAssignmentTest`. |

## 10. Fuera de alcance de este plan

- Pantallas Inertia/Vue.
- Registro de usuarios y creación de vínculos desde el registro (spec 003).
- Roles, permisos y `establishment_user.role` (spec 004).
- Auditoría (spec 005).
- Global scope, establecimiento activo, 404/403, jobs y ciclo de vida (spec 002).
- Cambio de zona horaria posterior al alta.
