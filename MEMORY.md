# MEMORY.md — app-turnos-reservas
Memoria del proyecto entre sesiones. Máximo ~50 líneas: resume o elimina lo que ya no aporte.

## Estado actual
- Proyecto Laravel creado con el starter kit oficial (Vue + Inertia + Fortify). Pest 4.7 y su plugin Laravel 4.1 instalados; la suite corre con Pest.
- Documentación en `docs/`; método SDD configurado (comandos `/sdd-*`, skills, constitución).
- Specs `001-tenancy-base` (alta) y `002-tenancy-aislamiento` (aislamiento y ciclo de vida) en borrador; `plan.md` y `tasks.md` de 001 creados.
- T1 y T2 de la spec 001 completadas: 51 tests pasan con Pest.
- T2: migración, modelo, enum y factory de `Establishment`; UUID público, estado activo, zona horaria por defecto y `name_normalized` único (RF-1, RF-4).
- Pendiente: revisar specs y actualizar `docs/SEGURIDAD.md`, `docs/DECISIONES.md`, `docs/SRS.md` y `docs/ARQUITECTURA.md`.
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
- Ejecutar T3 a T9 de la spec 001; luego revisar 002 y actualizar documentos.
