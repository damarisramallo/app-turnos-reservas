# Constitución — app-turnos-reservas

Principios innegociables. Toda spec, plan y tarea debe cumplirlos.

1. **La spec manda**: nada se implementa si no está en la spec activa. Si falta una decisión, se para y se pregunta.
2. **Sobreventa cero**: el cupo lo garantiza la base de datos (bloqueo de fila, índice único, `EXCLUDE`), no solo la aplicación.
3. **Aislamiento por establecimiento**: todo modelo de negocio tiene scope; saltearlo exige justificación escrita en el código.
4. **Lógica en Actions**: controladores finos; al frontend solo llegan objetos de datos explícitos.
5. **Créditos por libro de movimientos**: el saldo se calcula; nunca se edita.
6. **Tests como puerta**: concurrencia, tenancy, permisos y créditos se prueban primero. Prohibido avanzar con tests en rojo.
7. **Seguridad innegociable**: se cumplen los requisitos P0 de `docs/SEGURIDAD.md`; ningún secreto en el repositorio ni en prompts; todo paquete nuevo se verifica antes de instalarlo.
8. **Idioma**: código en inglés; interfaz y documentación en español.
