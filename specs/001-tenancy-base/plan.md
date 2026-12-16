# Plan — Spec 001: Alta de establecimientos, sedes y vínculos

**Estado:** aprobado

**Spec:** `specs/001-tenancy-base/spec.md` — aprobada

**Alcance:** implementar únicamente RF-1 a RF-18. Sin pantallas web, sin HTTP de tenancy, sin roles, auditoría ni aislamiento de lectura (spec 002).

## 1. Cumplimiento de la constitución

- **Spec manda:** solo altas, vínculos, ciclos de vida y consola. No se agregan pantallas ni endpoints.
- **Aislamiento:** esta spec crea la estructura multiestablecimiento; el scope y el establecimiento de la petición quedan para 002.
- **Lógica en Actions:** toda escritura ocurre en `app/Actions/Tenancy/`; los comandos solo validan entrada, llaman a la Action y muestran resultado.
- **Tests como puerta:** primero tests Pest, luego implementación; concurrencia real solo contra PostgreSQL.
- **Seguridad:** sin rutas HTTP de alta, `$fillable` explícito, IDs internos asignados en servidor, sin secretos.
- **Idioma:** código y nombres en inglés; mensajes de consola y documentación en español.

## 2. Archivos y responsabilidades

### 2.1 Archivos nuevos

| Archivo | Responsabilidad |
| --- | --- |
| `app/Support/Names/NameNormalizer.php` | Normalizar nombres con `squish + lower`, validar vacío y longitud máxima. Compartido por establecimientos y sedes. |
| `app/Enums/UserStatus.php` | Estado mínimo de usuario: `active`, `suspended`, `blocked`, `pending_deletion`. |
| `database/migrations/2026_12_02_000000_add_status_to_users_table.php` | Agregar `users.status` con default `active`. |
| `database/migrations/2026_12_02_000001_create_venues_table.php` | Crear `venues` con UUID, FK a establecimiento, nombre normalizado, dirección y estado. |
| `database/migrations/2026_12_02_000002_create_establishment_user_table.php` | Crear `establishment_user` con FK a usuario/establecimiento, estado y unicidad del par. |
| `app/Models/Venue.php` | Modelo de sede, relaciones, normalización de nombre y cast de estado. |
| `app/Models/EstablishmentUser.php` | Modelo del vínculo; tabla explícita `establishment_user`; sin UUID porque no hay URL pública. |
| `database/factories/VenueFactory.php` | Crear sedes activas/inactivas para tests. |
| `database/factories/EstablishmentUserFactory.php` | Crear vínculos activos/inactivos para tests. |
| `app/Actions/Tenancy/CreateVenue.php` | Alta de sede adicional. Reutilizada por el alta de establecimiento. |
| `app/Actions/Tenancy/CreateEstablishment.php` | Alta transaccional de establecimiento + sede principal. |
| `app/Actions/Tenancy/LinkUserToEstablishment.php` | Alta de vínculo activo con validaciones de usuario y establecimiento. |
| `app/Actions/Tenancy/DeactivateEstablishment.php` | Desactivar establecimiento de forma idempotente. |
| `app/Actions/Tenancy/ReactivateEstablishment.php` | Reactivar establecimiento de forma idempotente. |
| `app/Actions/Tenancy/DeactivateVenue.php` | Desactivar sede conservando datos. |
| `app/Actions/Tenancy/ReactivateVenue.php` | Reactivar sede solo si el establecimiento está activo. |
| `app/Actions/Tenancy/DeactivateEstablishmentUser.php` | Desactivar vínculo. |
| `app/Actions/Tenancy/ReactivateEstablishmentUser.php` | Reactivar vínculo con usuario habilitado y establecimiento activo. |
| `app/Actions/Tenancy/Concerns/TransitionsActiveStatus.php` | Centralizar la transición idempotente y el no-op sin `updated_at`. |
| `app/Actions/Tenancy/Data/CreateEstablishmentResult.php` | Resultado explícito con establecimiento y sede principal creados. |
| `app/Actions/Tenancy/Data/StatusChangeResult.php` | Resultado con `changed: bool` y estado final. |
| `app/Exceptions/Tenancy/TenancyRuleViolation.php` | Errores de negocio legibles para consola y tests. |
| `app/Console/Commands/Tenancy/CreateEstablishmentCommand.php` | Comando `establishment:create`. |
| `app/Console/Commands/Tenancy/CreateVenueCommand.php` | Comando `venue:create`. |
| `app/Console/Commands/Tenancy/LinkUserToEstablishmentCommand.php` | Comando `establishment:link-user`. |
| `app/Console/Commands/Tenancy/DeactivateEstablishmentCommand.php` | Comando `establishment:deactivate`. |
| `app/Console/Commands/Tenancy/ReactivateEstablishmentCommand.php` | Comando `establishment:reactivate`. |
| `app/Console/Commands/Tenancy/DeactivateVenueCommand.php` | Comando `venue:deactivate`. |
| `app/Console/Commands/Tenancy/ReactivateVenueCommand.php` | Comando `venue:reactivate`. |
| `app/Console/Commands/Tenancy/DeactivateEstablishmentUserCommand.php` | Comando `establishment:deactivate-link`. |
| `app/Console/Commands/Tenancy/ReactivateEstablishmentUserCommand.php` | Comando `establishment:reactivate-link`. |
| `tests/Feature/Tenancy/CreateEstablishmentCommandTest.php` | RF-1 a RF-4, RF-9. |
| `tests/Feature/Tenancy/CreateVenueCommandTest.php` | RF-5, RF-6, RF-9. |
| `tests/Feature/Tenancy/LinkUserToEstablishmentCommandTest.php` | RF-7, RF-8, RF-9, RF-10. |
| `tests/Feature/Tenancy/EstablishmentLifecycleCommandTest.php` | RF-11 a RF-14. |
| `tests/Feature/Tenancy/VenueLifecycleCommandTest.php` | RF-15, RF-16. |
| `tests/Feature/Tenancy/EstablishmentUserLifecycleCommandTest.php` | RF-17, RF-18. |
| `tests/Feature/Tenancy/MassAssignmentAndRoutesTest.php` | RF-10 y NFR de seguridad. |
| `tests/Feature/Tenancy/MainVenueTransactionTest.php` | Rollback del alta si falla la sede principal. |
| `tests/Feature/Tenancy/StructuralIsolationTest.php` | Unicidad de sede por establecimiento y multi-vínculo sin colisiones globales. |
| `tests/Unit/Tenancy/TimezoneValidationTest.php` | Zona horaria válida, inválida y default. |
| `tests/Concurrency/Tenancy/EstablishmentNameConcurrencyTest.php` | Concurrencia de nombres en PostgreSQL. |
| `tests/Concurrency/Tenancy/VenueNameConcurrencyTest.php` | Concurrencia de nombres de sede en PostgreSQL. |
| `tests/Concurrency/Tenancy/EstablishmentUserConcurrencyTest.php` | Concurrencia de vínculos en PostgreSQL. |
| `phpunit.pgsql.xml` | Configuración separada para la suite de concurrencia con PostgreSQL. |

### 2.2 Archivos modificados

| Archivo | Cambio |
| --- | --- |
| `app/Models/Establishment.php` | Agregar `venues()`, `establishmentLinks()`, delegar normalización a `NameNormalizer` y helper de estado activo. |
| `app/Models/User.php` | Agregar cast `status`, `establishmentLinks()` y `isEnabledForLink()`. |
| `database/factories/EstablishmentFactory.php` | Estados `active()`/`inactive()`. |
| `database/factories/UserFactory.php` | Estados `suspended()` y `blocked()`. |
| `tests/Unit/Tenancy/NameNormalizationTest.php` | Probar `NameNormalizer` y conservar el wrapper del modelo. |
| `tests/Feature/Tenancy/EstablishmentModelTest.php` | Relaciones, cast de estado y normalización compartida. |
| `tests/Pest.php` | Registrar `tests/Concurrency` con `TestCase` y `DatabaseTruncation`. |
| `MEMORY.md` | Estado final de la spec y comandos relevantes. |

### 2.3 No se tocan

- `resources/js/`, páginas Inertia, componentes Vue, controladores HTTP ni `routes/web.php`.
- La migración ya aplicada de `establishments`.
- Roles, permisos, auditoría, consentimientos, registro de usuarios, edición de sedes/establecimientos, `slug`, `is_main`, scope global y selector de establecimiento.
- `specs/001-tenancy-base/tasks.md`: se regenerará después de aprobar este plan.

## 3. Cambios de base de datos

### 3.1 `users`

Agregar:

| Columna | Tipo | Restricción |
| --- | --- | --- |
| `status` | string(20) | no nulo, default `active`, indexado |

Valores: `active`, `suspended`, `blocked`, `pending_deletion`.

La spec 003 seguirá siendo dueña del registro, transiciones y consentimientos; 001 solo lee el estado para aceptar o rechazar vínculos.

### 3.2 `venues`

| Columna | Tipo | Restricción |
| --- | --- | --- |
| `id` | bigint | PK |
| `uuid` | uuid | único, no nulo |
| `establishment_id` | FK | `RESTRICT` en delete/update, no nulo |
| `name` | string(255) | no nulo |
| `name_normalized` | string(255) | no nulo |
| `address` | text | no nulo |
| `status` | string(20) | no nulo, default `active` |
| `created_at`, `updated_at` | timestamps | |

Índices y restricciones:

- `UNIQUE (establishment_id, name_normalized)`.
- `INDEX (establishment_id, status)`.
- Sin `deleted_at`: la desactivación es por estado y no se borra físicamente.

### 3.3 `establishment_user`

| Columna | Tipo | Restricción |
| --- | --- | --- |
| `id` | bigint | PK |
| `establishment_id` | FK | `RESTRICT`, no nulo |
| `user_id` | FK | `RESTRICT`, no nulo |
| `status` | string(20) | no nulo, default `active` |
| `created_at`, `updated_at` | timestamps | |

Restricciones:

- `UNIQUE (user_id, establishment_id)`.
- `INDEX (user_id, status)`.
- `INDEX (establishment_id, status)`.
- Sin UUID: no hay URL pública en F1.
- Sin índice parcial de vínculo activo: se permiten varios activos en establecimientos distintos.
- Sin `role` ni notas internas: pertenecen a specs posteriores.

## 4. Actions y orden

### 4.1 Orden de dependencia en ejecución

| Orden | Action | RF | Responsabilidad |
| --- | --- | --- | --- |
| 1 | `CreateVenue` | RF-5, RF-6 | Validar establecimiento activo, nombre y dirección; crear sede. |
| 2 | `CreateEstablishment` | RF-1 a RF-4 | Validar y crear establecimiento; dentro de la misma transacción invoca `CreateVenue` para la sede principal. |
| 3 | `LinkUserToEstablishment` | RF-7, RF-8, RF-10 | Crear vínculo activo solo si usuario y establecimiento están habilitados. |
| 4 | `DeactivateEstablishment` | RF-11, RF-13, RF-14 | Desactivar o no-op. |
| 5 | `ReactivateEstablishment` | RF-12 a RF-14 | Reactivar o no-op. |
| 6 | `DeactivateVenue` | RF-13, RF-15 | Desactivar sede o no-op; permite dejar todas inactivas. |
| 7 | `ReactivateVenue` | RF-13, RF-16 | Reactivar sede si el establecimiento está activo. |
| 8 | `DeactivateEstablishmentUser` | RF-13, RF-17 | Desactivar vínculo o no-op. |
| 9 | `ReactivateEstablishmentUser` | RF-13, RF-18 | Reactivar vínculo si usuario y establecimiento están habilitados. |

### 4.2 Orden de implementación

1. Tests de normalización, zona horaria, estados y modelos.
2. Migraciones de `users.status`, `venues` y `establishment_user`.
3. `NameNormalizer`, `UserStatus`, modelos y factories.
4. `CreateVenue` y `CreateEstablishment`.
5. `LinkUserToEstablishment`.
6. Actions de ciclo de vida.
7. Comandos de consola.
8. Tests de asignación masiva, ausencia de rutas y aislamiento estructural.
9. Suite de concurrencia PostgreSQL.
10. `php artisan test`, `./vendor/bin/pint` y actualización de `MEMORY.md`.

## 5. Algoritmo en pseudocódigo

### 5.1 Utilidades compartidas

```text
normalizeName(value):
    return Str::squish(Str::lower(trim(value)))

validateName(value, field):
    if blank(value):
        throw validation(field, "El nombre es obligatorio")
    if length(trim(value)) > 255:
        throw validation(field, "El nombre no puede superar 255 caracteres")
    return normalizeName(value)

validateAddress(value):
    if blank(value):
        throw validation("address", "La dirección es obligatoria")
    return trim(value)

validateTimezone(value):
    timezone = blank(value) ? "America/Argentina/Buenos_Aires" : trim(value)
    try:
        new DateTimeZone(timezone)
    catch:
        throw validation("timezone", "La zona horaria no es válida")
    return timezone

transition(entity, target):
    if entity.status == target:
        return StatusChangeResult(changed: false, status: target)
    entity.status = target
    entity.save()
    return StatusChangeResult(changed: true, status: target)
```

### 5.2 `CreateVenue`

```text
execute(establishmentUuid, name, address):
    return DB::transaction:
        establishment = Establishment
            .where("uuid", establishmentUuid)
            .lockForUpdate()
            .first()

        if establishment is null:
            throw ruleViolation("El establecimiento no existe")
        if establishment.status != Active:
            throw ruleViolation("El establecimiento está desactivado")

        normalized = validateName(name, "name")
        address = validateAddress(address)

        if Venue.where(establishment.id, name_normalized=normalized).exists():
            throw ruleViolation("Ya existe una sede con ese nombre en el establecimiento")

        try:
            venue = new Venue
            venue.establishment_id = establishment.id
            venue.name = trim(name)
            venue.name_normalized = normalized
            venue.address = address
            venue.status = Active
            venue.save()
        catch UniqueConstraintViolation:
            throw ruleViolation("Ya existe una sede con ese nombre en el establecimiento")

        return venue
```

### 5.3 `CreateEstablishment`

```text
execute(name, timezone, venueName, venueAddress):
    return DB::transaction:
        normalized = validateName(name, "name")
        timezone = validateTimezone(timezone)
        venueName = blank(venueName) ? "Sede principal" : trim(venueName)
        venueAddress = validateAddress(venueAddress)

        if Establishment.where(name_normalized=normalized).exists():
            throw ruleViolation("Ya existe un establecimiento con ese nombre")

        try:
            establishment = new Establishment
            establishment.name = trim(name)
            establishment.name_normalized = normalized
            establishment.timezone = timezone
            establishment.status = Active
            establishment.save()
        catch UniqueConstraintViolation:
            throw ruleViolation("Ya existe un establecimiento con ese nombre")

        mainVenue = CreateVenue.execute(
            establishment.uuid,
            venueName,
            venueAddress
        )

        return CreateEstablishmentResult(establishment, mainVenue)
```

La sede principal se crea dentro de la misma transacción. Si falla, se revierte todo el alta.

### 5.4 `LinkUserToEstablishment`

```text
execute(establishmentUuid, email):
    return DB::transaction:
        establishment = Establishment
            .where("uuid", establishmentUuid)
            .lockForUpdate()
            .first()
        if establishment is null:
            throw ruleViolation("El establecimiento no existe")
        if establishment.status != Active:
            throw ruleViolation("El establecimiento está desactivado")

        user = User.where("email", email).lockForUpdate().first()
        if user is null:
            throw ruleViolation("El usuario no existe")
        if !user.isEnabledForLink():
            throw ruleViolation("El usuario no está habilitado")

        if EstablishmentUser.where(user.id, establishment.id).exists():
            throw ruleViolation("El usuario ya tiene un vínculo con el establecimiento")

        try:
            link = new EstablishmentUser
            link.user_id = user.id
            link.establishment_id = establishment.id
            link.status = Active
            link.save()
        catch UniqueConstraintViolation:
            throw ruleViolation("El usuario ya tiene un vínculo con el establecimiento")

        return link
```

No se busca ni se bloquea si el usuario tiene vínculos activos en otros establecimientos: varios activos están permitidos.

### 5.5 Ciclo de vida

```text
deactivateEstablishment(uuid):
    return DB::transaction:
        establishment = Establishment.where(uuid).lockForUpdate().firstOrFail()
        return transition(establishment, Inactive)

reactivateEstablishment(uuid):
    return DB::transaction:
        establishment = Establishment.where(uuid).lockForUpdate().firstOrFail()
        return transition(establishment, Active)

deactivateVenue(uuid):
    return DB::transaction:
        venue = Venue.where(uuid).lockForUpdate().firstOrFail()
        return transition(venue, Inactive)

reactivateVenue(uuid):
    return DB::transaction:
        venue = Venue.where(uuid).lockForUpdate().firstOrFail()
        if venue.status == Active:
            return StatusChangeResult(changed: false, status: Active)

        establishment = Establishment
            .where(id=venue.establishment_id)
            .lockForUpdate()
            .firstOrFail()

        if establishment.status != Active:
            throw ruleViolation("El establecimiento está desactivado")

        venue.status = Active
        venue.save()
        return StatusChangeResult(changed: true, status: Active)

deactivateEstablishmentUser(establishmentUuid, email):
    return DB::transaction:
        link = resolveLinkForUpdate(establishmentUuid, email)
        return transition(link, Inactive)

reactivateEstablishmentUser(establishmentUuid, email):
    return DB::transaction:
        establishment = Establishment.where(uuid).lockForUpdate().firstOrFail()
        user = User.where(email).lockForUpdate().firstOrFail()
        link = EstablishmentUser.where(user.id, establishment.id).lockForUpdate().firstOrFail()

        if link.status == Active:
            return StatusChangeResult(changed: false, status: Active)
        if establishment.status != Active:
            throw ruleViolation("El establecimiento está desactivado")
        if !user.isEnabledForLink():
            throw ruleViolation("El usuario no está habilitado")

        link.status = Active
        link.save()
        return StatusChangeResult(changed: true, status: Active)
```

El no-op ocurre antes de escribir: no se actualiza `updated_at` y no se crea ninguna transición.

## 6. Interfaz

No hay pantallas en 001. La interfaz es la consola; no se crean controladores, rutas, páginas Inertia ni componentes Vue.

| Comando | Uso | Salida esperada |
| --- | --- | --- |
| `establishment:create` | `php artisan establishment:create "CrossFit Norte" "Av. Siempre Viva 123" --timezone=America/Argentina/Buenos_Aires --venue-name="Sede Centro"` | Establecimiento y sede principal creados, con UUID. |
| `venue:create` | `php artisan venue:create <establishment-uuid> "Sede Norte" "Calle 123"` | Sede creada con UUID. |
| `establishment:link-user` | `php artisan establishment:link-user <establishment-uuid> admin@example.com` | Vínculo activo creado. |
| `establishment:deactivate` | `php artisan establishment:deactivate <uuid>` | Desactivado o “sin cambios”. |
| `establishment:reactivate` | `php artisan establishment:reactivate <uuid>` | Reactivado o “sin cambios”. |
| `venue:deactivate` | `php artisan venue:deactivate <uuid>` | Sede desactivada o “sin cambios”. |
| `venue:reactivate` | `php artisan venue:reactivate <uuid>` | Sede reactivada o error si el establecimiento está inactivo. |
| `establishment:deactivate-link` | `php artisan establishment:deactivate-link <establishment-uuid> user@example.com` | Vínculo desactivado o “sin cambios”. |
| `establishment:reactivate-link` | `php artisan establishment:reactivate-link <establishment-uuid> user@example.com` | Vínculo reactivado o error de habilitación. |

Códigos de salida:

- `0`: éxito o no-op.
- `2`: error de validación o regla de negocio.
- `1`: error inesperado.

El nombre de la sede principal es opcional y usa `Sede principal` por defecto. La dirección es obligatoria. Los comandos no son interactivos para facilitar SSH y automatización.

## 7. Decisiones técnicas y alternativas descartadas

| Decisión | Alternativa descartada | Motivo |
| --- | --- | --- |
| Agregar `users.status` mínimo en 001 | Diferir todo a spec 003 | RF-7/RF-18 y el criterio de bloqueado/suspendido no se pueden verificar sin un estado persistido. |
| Tabla `venues` separada | Guardar sedes en JSON dentro de `establishments` | No permite unicidad por establecimiento, FK ni ciclo de vida claro. |
| Columna `name_normalized` + índice único | Índice funcional `lower(btrim(...))` | La columna es explícita, portable y ya se usa en `establishments`. |
| `UNIQUE (establishment_id, name_normalized)` | Único global de nombre de sede | El mismo nombre debe poder existir en establecimientos distintos. |
| Sin `is_main` | Bandera `is_main` o `main_venue_id` | D-28 lo prohíbe; la sede principal solo se crea en el alta. |
| `UNIQUE (user_id, establishment_id)` sin índice parcial activo | Único parcial solo para vínculos activos | Debe existir un único vínculo por par, aunque esté inactivo, para poder reactivarlo. Varios activos en establecimientos distintos son válidos. |
| No cascada al desactivar establecimiento | Desactivar automáticamente sedes y vínculos | D-26: el ciclo de vida del establecimiento no modifica vínculos ni borra datos; los efectos de acceso son de 002. |
| No-op con salida temprana | Guardar siempre y actualizar `updated_at` | D-27 exige no tocar `updated_at` ni generar transición nueva. |
| Transacción + `lockForUpdate` + índices únicos | Validaciones solo en aplicación | La base debe ser la última defensa ante concurrencia. |
| UUID generado por trait en servidor | UUID recibido desde consola o ID secuencial público | Evita exponer IDs internos y confiar en entrada. |
| `$fillable` explícito y asignación directa de campos internos | `$guarded = []` o mass assignment | Evita que `establishment_id`, `user_id`, `status` o `name_normalized` se fijen desde entrada. |
| `EstablishmentUser` con tabla singular explícita | Nombre plural por convención | La tabla del SRS es `establishment_user`. |
| Comandos explícitos por caso de uso | Un comando genérico `tenancy:status` | Comandos explícitos son más claros, testeables y seguros para operación. |
| Sin interfaz web en F1 | CRUD Inertia/Vue mínimo | La spec limita F1 a consola y las pantallas pertenecen a specs posteriores. |
| Sin global scope en 001 | Implementar el scope ahora | El establecimiento de la petición y el aislamiento de lectura son spec 002. |

## 8. Estrategia de tests con Pest

### 8.1 Unitarios

- `NameNormalizerTest`: mayúsculas, espacios al inicio/fin/repetidos, acentos distintos, vacío y longitud máxima.
- `TimezoneValidationTest`: default, IANA válida e IANA inválida.

### 8.2 Feature por RF

**`CreateEstablishmentCommandTest`**

- Crea establecimiento activo, UUID y sede principal activa.
- Usa `Sede principal` si no se indica nombre de sede.
- Rechaza dirección faltante.
- Usa zona horaria default si se omite.
- Rechaza zona horaria inválida.
- Rechaza nombre faltante o mayor a 255.
- Rechaza nombre duplicado sin distinguir mayúsculas ni espacios.
- Permite nombres que solo difieren en acentos.
- La sede principal queda asociada al establecimiento correcto.
- Si falla la creación de la sede, no queda establecimiento persistido.

**`CreateVenueCommandTest`**

- Crea sede activa en establecimiento activo.
- Rechaza establecimiento inexistente.
- Rechaza establecimiento inactivo.
- Rechaza nombre o dirección faltantes.
- Rechaza nombre repetido en el mismo establecimiento, sin distinguir mayúsculas ni espacios.
- Permite el mismo nombre de sede en establecimientos distintos.
- Permite nombres que solo difieren en acentos.

**`LinkUserToEstablishmentCommandTest`**

- Crea vínculo activo con usuario activo y establecimiento activo.
- Rechaza par usuario-establecimiento ya existente, activo o inactivo.
- Permite varios vínculos activos del mismo usuario en establecimientos distintos.
- Rechaza establecimiento inactivo.
- Rechaza usuario inexistente.
- Rechaza usuario suspendido, bloqueado o pendiente de borrado.
- No acepta `user_id`, `establishment_id` ni `status` desde entrada.

**Ciclo de vida**

- Desactiva y reactiva establecimiento.
- Desactiva y reactiva sede.
- Desactiva y reactiva vínculo.
- Permite que todas las sedes queden inactivas.
- Rechaza reactivar sede si el establecimiento está inactivo.
- Rechaza reactivar vínculo si el establecimiento está inactivo.
- Rechaza reactivar vínculo si el usuario no está habilitado.
- Permite reactivar vínculo aunque el usuario tenga otros vínculos activos en otros establecimientos.
- No borra filas ni historial.
- No-op repetido: no cambia estado, no actualiza `updated_at`, retorna código 0.

**Seguridad y rutas**

- `MassAssignmentAndRoutesTest`: campos internos no asignables; no existen rutas HTTP de alta o modificación de tenancy.
- No se aceptan IDs internos; los comandos resuelven por UUID o email.

### 8.3 Aislamiento entre establecimientos

En 001 no hay scope global ni endpoints; el aislamiento completo es spec 002. Se prueban las garantías estructurales:

- La unicidad de nombre de sede es por establecimiento, no global.
- El mismo usuario puede tener vínculos activos en establecimientos distintos.
- El mismo par usuario-establecimiento no puede duplicarse.
- Las sedes y vínculos se crean con `establishment_id` asignado en servidor.
- No hay rutas que acepten `establishment_id` desde la petición.

### 8.4 Concurrencia en PostgreSQL

- Suite separada `tests/Concurrency` con `DatabaseTruncation`.
- `phpunit.pgsql.xml` apunta a una base PostgreSQL de test.
- Se ejecutan procesos paralelos con `Symfony\Component\Process\Process` o `Process::pool`, cada uno invocando el comando de Artisan correspondiente.
- Casos:
  - Dos altas simultáneas con el mismo nombre de establecimiento: una gana, la otra falla por unicidad.
  - Dos altas simultáneas de sede con el mismo nombre en el mismo establecimiento: una gana, la otra falla.
  - Dos vínculos simultáneos para el mismo par: uno gana, el otro falla.
  - Dos vínculos simultáneos del mismo usuario en establecimientos distintos: ambos ganan.
  - Dos sedes con el mismo nombre en establecimientos distintos: ambas ganan.
- En SQLite los tests de concurrencia se omiten con mensaje explícito; los tests secuenciales y los índices únicos siguen ejecutándose.

### 8.5 Cierre

- `php artisan test` en verde.
- `./vendor/bin/pint` sin cambios.
- Suite de concurrencia ejecutada contra PostgreSQL.
- `MEMORY.md` actualizado.

## 9. Cobertura de requisitos

| RF | Dónde se cubre |
| --- | --- |
| RF-1 | `CreateEstablishment`, transacción con sede principal, comando, tests. |
| RF-2 | Validación de nombre, zona horaria, dirección y nombre de sede en Actions/comandos. |
| RF-3 | Default `America/Argentina/Buenos_Aires` en validación y modelo. |
| RF-4 | `NameNormalizer`, `name_normalized` único, tests de duplicados y acentos. |
| RF-5 | `CreateVenue`, `venue:create`, unicidad por establecimiento y estado activo. |
| RF-6 | Validación de establecimiento existente/activo, nombre y dirección. |
| RF-7 | `LinkUserToEstablishment`, usuario habilitado, establecimiento activo y unique del par. |
| RF-8 | Sin bloqueo por otros vínculos activos; tests multiestablecimiento. |
| RF-9 | Los nueve comandos de consola y sus tests. |
| RF-10 | Sin rutas HTTP de tenancy, `$fillable` explícito y test de asignación masiva. |
| RF-11 | `DeactivateEstablishment` y comando. |
| RF-12 | `ReactivateEstablishment` y comando. |
| RF-13 | `TransitionsActiveStatus`, `StatusChangeResult`, tests de no-op y `updated_at`. |
| RF-14 | Comandos de ciclo de vida de establecimiento. |
| RF-15 | `DeactivateVenue`, permite todas inactivas y conserva datos. |
| RF-16 | `ReactivateVenue`, exige establecimiento activo. |
| RF-17 | `DeactivateEstablishmentUser`; el estado inactivo quita acceso según 002. |
| RF-18 | `ReactivateEstablishmentUser`, valida usuario y establecimiento, ignora otros vínculos activos. |

## 10. Riesgos

1. **`users.status`:** se implementa el estado mínimo en 001 para cumplir RF-7/RF-18 y el criterio de bloqueado/suspendido; 003 completará transiciones, registro y consentimientos.
2. **Concurrencia real:** requiere PostgreSQL; SQLite solo valida unicidad secuencial.
3. **Alcance:** no se implementan pantallas, rutas HTTP ni aislamiento de lectura; eso es spec 002.
4. **Plan anterior:** este documento reemplaza el plan desactualizado de 001.
