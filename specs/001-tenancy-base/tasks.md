# Tareas — Spec 001: Alta de establecimientos, sedes y vínculos

Estado: aprobado

Punto de partida: T1 (Pest) y T2 (modelo `Establishment`) del `tasks.md` anterior ya están completadas. Esta lista cubre el trabajo restante.

Regla: en cada tarea, primero el test que falla, luego la implementación, y no se pasa a la siguiente hasta dejar la suite en verde.

- [x] **T1. Migraciones, modelos y factories de sedes y vínculos.** RF-5, RF-6, RF-7, RF-8
  - Hecho cuando las migraciones de `venues` y `establishment_user`, sus modelos y factories existen; los tests verifican UUID, estado activo por defecto, FK `RESTRICT`, unicidad de nombre de sede por establecimiento y unicidad del par usuario-establecimiento, y `php artisan test --filter=Tenancy` está en verde.

- [ ] **T2. Estado de usuario, normalización y elegibilidad para vínculos.** RF-2, RF-3, RF-4, RF-7, RF-18
  - Hecho cuando `users.status`, `UserStatus`, `NameNormalizer` y `User::isEnabledForLink()` existen; los tests cubren usuario activo, suspendido, bloqueado y pendiente de borrado, normalización con mayúsculas/espacios/acentos y zona horaria por defecto, y `php artisan test --filter=Tenancy` está en verde.

- [ ] **T3. Implementar `CreateVenue` y `venue:create`.** RF-5, RF-6, RF-9
  - Hecho cuando el comando crea una sede activa en un establecimiento activo y rechaza establecimiento inexistente o inactivo, nombre o dirección faltantes y nombre repetido en el mismo establecimiento; `php artisan test --filter=CreateVenue` está en verde.

- [ ] **T4. Implementar `CreateEstablishment` y `establishment:create`.** RF-1, RF-2, RF-3, RF-4, RF-9
  - Hecho cuando el comando crea establecimiento y sede principal en una sola transacción, usa `Sede principal` por defecto, exige dirección, aplica la zona horaria por defecto, rechaza duplicados normalizados y revierte todo si falla la sede; `php artisan test --filter=CreateEstablishment` está en verde.

- [ ] **T5. Implementar `LinkUserToEstablishment` y `establishment:link-user`.** RF-7, RF-8, RF-9, RF-10
  - Hecho cuando el comando crea un vínculo activo, rechaza par duplicado, establecimiento inactivo y usuario no habilitado, permite varios vínculos activos en establecimientos distintos y no acepta IDs internos desde entrada; `php artisan test --filter=LinkUser` está en verde.

- [ ] **T6. Ciclo de vida de establecimientos.** RF-11, RF-12, RF-13, RF-14
  - Hecho cuando `DeactivateEstablishment`, `ReactivateEstablishment` y sus comandos cambian el estado; repetir la operación devuelve código 0, no actualiza `updated_at` ni borra datos; `php artisan test --filter=EstablishmentLifecycle` está en verde.

- [ ] **T7. Ciclo de vida de sedes.** RF-13, RF-15, RF-16
  - Hecho cuando `DeactivateVenue`, `ReactivateVenue` y sus comandos permiten dejar todas las sedes inactivas, rechazan reactivar una sede con establecimiento inactivo y aplican el no-op sin escribir; `php artisan test --filter=VenueLifecycle` está en verde.

- [ ] **T8. Ciclo de vida de vínculos.** RF-13, RF-17, RF-18
  - Hecho cuando `DeactivateEstablishmentUser`, `ReactivateEstablishmentUser` y sus comandos cambian el estado, rechazan reactivar con establecimiento inactivo o usuario no habilitado y permiten reactivar aunque existan otros vínculos activos; `php artisan test --filter=EstablishmentUserLifecycle` está en verde.

- [ ] **T9. Asignación masiva, rutas y aislamiento estructural.** RF-10; NFR de seguridad
  - Hecho cuando los tests confirman que `uuid`, `status`, `name_normalized`, `establishment_id` y `user_id` no son asignables desde entrada; no existen rutas HTTP de tenancy; el mismo nombre de sede puede existir en establecimientos distintos y el mismo usuario puede tener vínculos activos en establecimientos distintos; `php artisan test --filter=Security` está en verde.

- [ ] **T10. Concurrencia PostgreSQL y cierre de la spec.** RF-4, RF-7, RF-8; NFR de integridad
  - Hecho cuando la suite `tests/Concurrency` pasa contra PostgreSQL: dos altas simultáneas del mismo nombre de establecimiento o sede dejan una sola fila, dos vínculos simultáneos del mismo par dejan uno solo, y dos vínculos o sedes en establecimientos distintos prosperan; además `php artisan test` y `./vendor/bin/pint` quedan verdes y `MEMORY.md` refleja el estado final.

## Nota de granularidad

T1 a T3 y T6 a T9 se estiman en 20-30 minutos. T4, T5 y T10 pueden llegar a 30-40 minutos. Si se exige estrictamente ≤30 minutos, la división natural es separar la spec en **001A (RF-1 a RF-10: altas y vínculos)** y **001B (RF-11 a RF-18: ciclo de vida)**.
