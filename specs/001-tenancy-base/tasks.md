# Tareas — Spec 001: Alta de establecimientos, sedes y vínculos

Estado: borrador

En cada tarea, escribir primero el test que falla, luego la implementación y dejar la suite en verde antes de pasar a la siguiente. La spec tiene 9 tareas; no hace falta dividirla.

- [x] **T1. Alinear la base de tests con Pest.** Sin RF; prerrequisito.
  - Hecho cuando `vendor/bin/pest --version` funciona, `php artisan test` ejecuta la suite existente sin fallos y no se modificó lógica de la aplicación.

- [x] **T2. Crear migración, modelo y factory de `Establishment`.** RF-1, RF-4.
  - Hecho cuando la migración y la factory crean un establecimiento activo con UUID único, `name_normalized` único y zona horaria por defecto, y los tests de modelo pasan.
  - Cubre RF-1 (alta de establecimiento) y RF-4 (unicidad por nombre normalizado).

- [ ] **T3. Crear migración, modelo y factory de `Venue`.** RF-5, RF-6.
  - Hecho cuando una sede se crea activa y asociada a un establecimiento existente, la FK usa `RESTRICT` y los tests de modelo pasan.

- [ ] **T4. Crear migración, modelo y factory de `EstablishmentUser`.** RF-7.
  - Hecho cuando el vínculo se crea activo, la base rechaza dos filas para el mismo usuario y establecimiento, y los tests de modelo pasan.

- [ ] **T5. Implementar `CreateEstablishment` y `establishment:create`.** RF-1, RF-2, RF-3, RF-4, RF-9.
  - Hecho cuando el comando crea el establecimiento, aplica la zona horaria por defecto y rechaza nombre faltante, zona inválida o nombre duplicado normalizado.

- [ ] **T6. Implementar `CreateVenue` y `venue:create`.** RF-5, RF-6, RF-9.
  - Hecho cuando el comando crea la sede activa y rechaza un establecimiento inexistente sin aceptar `establishment_id` desde datos masivos.

- [ ] **T7. Implementar `LinkUserToEstablishment` y `establishment:link-user`.** RF-7, RF-8, RF-9, RF-10.
  - Hecho cuando el comando crea el vínculo activo, rechaza el par duplicado y rechaza un segundo vínculo activo del mismo usuario en otro establecimiento.

- [ ] **T8. Endurecer asignación masiva y campos del servidor.** RF-10; NFR de seguridad.
  - Hecho cuando los tests confirman que `uuid`, `status`, `name_normalized`, `establishment_id` y `user_id` no pueden fijarse desde datos masivos.

- [ ] **T9. Probar concurrencia y cerrar la spec.** NFR de integridad; criterios de finalización.
  - Hecho cuando el caso concurrente de vínculo se valida en PostgreSQL, `php artisan test` y `./vendor/bin/pint` quedan verdes y `MEMORY.md` refleja el estado.
