---
description: SDD · Redacta la spec a partir del SRS (uso - /sdd-spec 002-nombre alcance)
agent: plan
---
NO escribas código en ningún momento. Lee docs/constitution.md, docs/DECISIONES.md y MEMORY.md, y usa la skill sdd.

Carpeta de la spec: specs/$1/
Alcance (el texto que va después del nombre de la carpeta): $ARGUMENTS

Tu trabajo:
1. Localiza en docs/SRS.md, docs/SEGURIDAD.md y docs/ARQUITECTURA.md los requisitos (RF, RN, RS, CA, ADR) que corresponden a este alcance. Si algo contradice docs/DECISIONES.md, manda DECISIONES: avísame.
2. Redacta specs/$1/spec.md siguiendo la plantilla de la skill sdd, con requisitos en EARS y "Estado: borrador". Cada RF cita entre paréntesis los IDs de origen. No copies párrafos del SRS: referencia sus IDs.
3. Solo el QUÉ y el POR QUÉ: nada de stack, arquitectura ni nombres de archivos o tablas.
4. Lo ambiguo, o lo que dependa de otra spec aún no hecha, va a "Dudas abiertas" como [NECESITA ACLARACIÓN]. Si necesitas decidir algo antes de escribir, hazme como máximo 3 preguntas, de una en una.
