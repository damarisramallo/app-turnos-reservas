---
description: SDD · Valida la spec RF por RF (tests + Chrome DevTools)
agent: build
---
Recorre specs/$1/spec.md requisito por requisito. Para cada RF indica qué test lo cubre y el resultado de ejecutarlo con `php artisan test`.

Los RF de interfaz que no se puedan testear con Pest, verifícalos con el MCP de Chrome DevTools
(incluida la vista móvil de 375 px y la consola sin errores).

Recorre también la skill security-checklist e indica qué puntos aplican y cómo los comprobaste.
Si algún RF no está cubierto o falla, dilo claramente. NO arregles nada todavía.
Después comprueba los criterios de finalización y dame un veredicto: ¿la spec está cumplida?
