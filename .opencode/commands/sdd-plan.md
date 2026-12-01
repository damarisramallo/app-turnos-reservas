---
description: SDD · Genera el plan técnico de una spec aprobada
agent: plan
---
Lee docs/constitution.md, docs/ARQUITECTURA.md, AGENTS.md y specs/$1/spec.md. Usa la skill sdd y, si aplica, las skills booking-engine, tenancy y security-checklist. Si necesitas documentación de Laravel, Inertia, Vue o Pest, consúltala con el MCP de Context7.
NO escribas código.

Genera specs/$1/plan.md con: archivos que se crean o modifican y la responsabilidad de cada uno,
Actions y su orden, cambios de base de datos (tablas, índices, restricciones), algoritmo en
pseudocódigo, cómo se pinta en la interfaz, decisiones técnicas justificadas (con su alternativa
descartada) y estrategia de tests con Pest (concurrencia y aislamiento entre establecimientos cuando apliquen).

Todo debe respetar la constitución y cubrir todos los RF. Marca qué RF cubre cada parte.
Si la spec no está aprobada o tiene dudas abiertas, para y avísame.
