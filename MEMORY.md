# MEMORY.md — app-turnos-reservas
Memoria del proyecto entre sesiones. Máximo ~50 líneas: resume o elimina lo que ya no aporte.

## Estado actual
- Proyecto Laravel creado con el starter kit oficial (Vue + Inertia + Fortify). Pest 4.7 y su plugin Laravel 4.1 instalados; la suite corre con Pest.
- Documentación en `docs/`; método SDD configurado (comandos `/sdd-*`, skills, constitución).
- Spec `001-tenancy-base` aprobada y spec `002-tenancy-aislamiento` en borrador: sede principal automática, varios vínculos activos por usuario y selector de establecimiento.
- `plan.md` y `tasks.md` de 001 regenerados y aprobados; cubren RF-1 a RF-18 y el trabajo restante T3-T10.
- Base previa completada: Pest y migración/modelo/factory de `Establishment` (T1/T2 del tasks anterior).
- T1 actual completada: migraciones, modelos y factories de `Venue` y `EstablishmentUser`; UUID público, estados activos, FKs `RESTRICT` y unicidades por establecimiento/par.
- T2 actual completada: `users.status`, `UserStatus`, `NameNormalizer`, `User::isEnabledForLink()` y estados de factory; 71 tests pasan con Pest.
- Docs alineados: ADR-003, `DECISIONES` D-20 a D-29, `SEGURIDAD` y `SRS`.
- BD local: pgsql turnos; tests: SQLite en memoria.

## Decisiones (y por qué)
- Monolito modular en Laravel con PostgreSQL: las reservas necesitan transacciones en una sola base.
- Multitenancy de base única con `establishment_id` y *global scope*.
- F1: reservas confirmadas directo; crédito al reservar; sin solapamiento de profesores.
- El detalle y los pendientes están en `docs/DECISIONES.md`.

## Aprendizajes y errores a evitar
- `composer dump-autoload` optimizado se colgó en Windows; se resolvió desactivando temporalmente `optimize-autoloader`, generando el autoload y restaurando la configuración.
- `composer audit` reporta 2 avisos en `symfony/serializer`; revisar fuera de T1.

## Próximos pasos
- Ejecutar T3 de 001: alta de establecimiento con sede principal en la misma transacción. La 002 sigue en borrador y sin plan ni tareas.
