---
description: SDD · Implementa UNA tarea, tests primero (uso - /sdd-implement 002-nombre T3)
agent: build
---
Implementa SOLO la tarea $2 de specs/$1/tasks.md, siguiendo specs/$1/plan.md, docs/constitution.md y la skill sdd.
Si la tarea toca reservas, créditos, datos de negocio, permisos o entrada de datos, carga también las skills booking-engine, tenancy y security-checklist.

1. Escribe primero los tests con Pest y comprueba que fallan.
2. Escribe el código hasta que pasen.
3. Ejecuta `php artisan test` y `./vendor/bin/pint` y muéstrame el resultado.
4. Marca $2 como hecha en tasks.md e indica qué RF cubre.
5. Actualiza MEMORY.md.
6. Al terminar, propón el mensaje de commit con el formato "spec-NNN: Tn descripcion corta", seguido de un segundo párrafo de una línea con los RF cubiertos. No ejecutes git commit.

Después PÁRATE. No empieces la siguiente tarea.
