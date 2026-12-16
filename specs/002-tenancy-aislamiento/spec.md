# Spec 002 — Aislamiento y ciclo de vida del acceso

Estado: borrador

## Contexto y objetivo
La spec 001 crea establecimientos, sedes y vínculos, y define el estado del establecimiento y los comandos para desactivarlo y reactivarlo. Esta spec define cómo se resuelve el establecimiento de la petición, cómo se protegen los datos entre establecimientos y qué efectos tiene el ciclo de vida del acceso sin perder información. Un usuario puede tener varios vínculos activos en establecimientos distintos; en ese caso elige con cuál operar. Es la base de la seguridad multiestablecimiento: corregirla después sería muy costoso. Orígenes: ADR-003, RS-012, RS-030, RS-042, RS-046, RS-050, RS-066, RNF-03, RNF-12, RF-010, RF-031, SRS 7.1; decisiones D-20 a D-27.

## Dependencias
- La 002 aplica el aislamiento a los modelos creados en la 001.
- La 001 define el alta y el ciclo de vida de establecimientos, sedes y vínculos.
- La 003 define autenticación, sesiones, estados de cuenta y bloqueo/desactivación.
- La 004 define roles, 2FA y operador.
- La 005 define auditoría de las acciones del operador.

## Usuarios
- **Operador del sistema (Superadministrador):** actor global que no necesita vínculo ni establecimiento activo. Es la excepción explícita a “sin vínculo no se accede”. En F1 sus comandos de consola se protegen con el acceso al servidor (SSH con llave); el 2FA aplica a su inicio de sesión web (spec 004). Desactiva y reactiva establecimientos y vínculos según la spec 001 y esta spec. Su rol y permisos se definen en la spec 004.
- **Usuario de un establecimiento:** usuario con uno o más vínculos activos que opera sobre los datos del establecimiento seleccionado. Su autenticación se define en la spec 003; sus roles y permisos, en la spec 004.
- **Sistema:** ejecuta trabajos en segundo plano y tareas globales con el establecimiento correspondiente.

## Historias de usuario
- HU-1. Como usuario de un establecimiento, quiero ver y modificar solo los datos de mi establecimiento para que mi información no se mezcle con la de otros.
- HU-2. Como operador del sistema, quiero desactivar y reactivar establecimientos y vínculos sin perder datos para suspender o restaurar el servicio.
- HU-3. Como responsable del producto, quiero que el aislamiento sea automático y verificable para evitar fugas de datos entre clientes.
- HU-4. Como usuario autenticado sin vínculo activo, quiero ver un aviso claro y poder cerrar sesión para entender por qué no puedo entrar.
- HU-5. Como usuario con varios vínculos activos, quiero elegir en qué establecimiento operar sin bloquear mi cuenta.
- HU-6. Como operador, quiero leer y reparar un establecimiento desactivado sin reabrirlo para atender incidentes.

## Definiciones
- **Establecimiento activo:** establecimiento habilitado para operar; su estado se comprueba en cada petición.
- **Establecimiento desactivado:** establecimiento que conserva sus datos pero no permite operar sobre ellos.
- **Establecimiento de la petición:** establecimiento resuelto para la petición a partir del vínculo activo. Si el usuario tiene un solo vínculo activo, se selecciona automáticamente; si tiene varios, lo elige explícitamente. No existe para el operador.
- **Vínculo activo:** vínculo habilitado que puede dar acceso a su establecimiento. Un usuario puede tener varios vínculos activos en establecimientos distintos, con máximo uno por par usuario-establecimiento. Un vínculo activo hacia un establecimiento desactivado sigue contando como activo.
- **Vínculo inactivo:** vínculo deshabilitado que no da acceso ni se considera para resolver el establecimiento de la petición.
- **Datos de negocio:** todo dato que pertenece a un establecimiento (alumnos, clases, reservas, planes, sedes, profesores, actividades, membresías, pagos, etc.). Los datos globales son usuarios, textos y consentimientos de plataforma y definición de permisos; los consentimientos específicos de un gimnasio pertenecen al establecimiento.
- **Petición:** acceso web, comando de consola o trabajo en segundo plano.
- **Aviso de cuenta sin asignación:** “Tu cuenta no está asignada a ningún establecimiento”.
- **Aviso de establecimiento desactivado:** mensaje que informa que el establecimiento está desactivado y que debe contactarse al operador, sin revelar motivos ni notas internas; el texto exacto se define en el plan.
- **Selector de establecimiento:** pantalla o mecanismo que permite elegir entre varios vínculos activos. La selección se revalida en cada petición.
- **Registro técnico:** registro de diagnóstico con identificadores y tipo de fallo, sin datos sensibles.
- **Tarea global:** trabajo que recorre establecimientos de a uno.

## Requisitos funcionales
- RF-1: CUANDO un usuario autenticado distinto del operador tiene exactamente un vínculo activo, EL SISTEMA toma el establecimiento de ese vínculo como el establecimiento de la petición y comprueba su estado en cada petición, sin confiar en lo guardado en la sesión. (ADR-003, D-26)
- RF-2: SI un usuario autenticado distinto del operador no tiene ningún vínculo activo, ENTONCES EL SISTEMA le muestra la pantalla “Tu cuenta no está asignada a ningún establecimiento” y solo le permite cerrar sesión; no accede a datos de negocio. (D-20)
- RF-3: CUANDO un usuario autenticado distinto del operador tiene más de un vínculo activo, EL SISTEMA le muestra el selector de establecimiento y le permite operar sobre el establecimiento seleccionado, sin bloquear su cuenta. La selección se revalida en cada petición; si el vínculo seleccionado deja de estar activo, EL SISTEMA vuelve al selector o al aviso de cuenta sin asignación según corresponda. (D-21)
- RF-4: MIENTRAS el operador actúa como Superadministrador, EL SISTEMA no le exige vínculo ni establecimiento activo y lo trata como excepción explícita a la regla de acceso sin vínculo. (D-22, D-18)
- RF-5: CUANDO un usuario distinto del operador accede a datos de negocio, EL SISTEMA solo le muestra y le permite modificar datos del establecimiento de la petición. (RS-030, RNF-03)
- RF-6: CUANDO se crea un dato de negocio, EL SISTEMA lo asocia al establecimiento de la petición; el usuario no puede indicar ni modificar otro establecimiento. (RS-037, RNF-03)
- RF-7: SI una petición intenta leer, modificar o borrar un recurso inexistente, borrado, de otro establecimiento o con identificador mal formado, ENTONCES EL SISTEMA responde 404 con el mismo cuerpo en todos los casos; no se exige igualar tiempos. (RS-030, RS-046)
- RF-8: SI una petición intenta asociar un dato de negocio con un recurso de otro establecimiento —por ejemplo, asignar una clase del establecimiento A a una sede del establecimiento B—, ENTONCES EL SISTEMA rechaza la operación sin revelar si el recurso ajeno existe. (RS-030)
- RF-9: EL SISTEMA usa UUID como identificador público de los recursos de negocio. (RS-046)
- RF-10: CUANDO se ejecuta un trabajo en segundo plano, EL SISTEMA lo asocia a un establecimiento; SI falta el establecimiento, ENTONCES el trabajo falla de forma permanente, sin reintentos, y se registra en el registro técnico solo con identificadores y tipo de fallo, sin datos sensibles. (RS-042)
- RF-11: CUANDO una tarea global recorre establecimientos, EL SISTEMA los procesa de a uno y saltea los desactivados. (RS-042)
- RF-12: CUANDO un trabajo está en curso y su establecimiento se desactiva, EL SISTEMA deja terminar ese trabajo; los trabajos nuevos de ese establecimiento no arrancan. (D-26)
- RF-13: CUANDO el establecimiento de la petición está desactivado y pertenece al usuario, EL SISTEMA responde 403 con un aviso; SI el establecimiento es de otro, ENTONCES responde 404 como cualquier recurso ajeno. (D-23)
- RF-14: EL SISTEMA comprueba primero la pertenencia y después el estado o el permiso: responde 404 si el recurso es ajeno y 403 si el establecimiento está desactivado o falta el permiso. (D-23)
- RF-15: MIENTRAS un establecimiento está desactivado, EL SISTEMA permite al operador leer sus datos, usar la reactivación definida en la spec 001 y gestionar sus vínculos; no le permite ninguna otra operación sobre ese establecimiento. (D-24, D-27)
- RF-16: CUANDO cambia el estado de un establecimiento según la spec 001, EL SISTEMA aplica los efectos de esta spec; SI no hubo cambio de estado, ENTONCES no aplica efectos y el comando de la spec 001 informa. (D-26, D-27)
- RF-17: CUANDO un establecimiento se desactiva, EL SISTEMA no modifica sus vínculos; sus usuarios dejan de acceder desde la petición siguiente. (D-26)
- RF-18: CUANDO un establecimiento se reactiva, EL SISTEMA no modifica sus vínculos; sus usuarios recuperan el acceso desde la petición siguiente y no se reprocesa nada. (D-26)
- RF-19: CUANDO el operador deja un establecimiento sin vínculos activos, EL SISTEMA le avisa por consola. (D-26)
- RF-20: CUANDO el operador desactiva un vínculo activo, EL SISTEMA le quita el acceso al establecimiento desde la petición siguiente. (D-25)
- RF-21: CUANDO el operador reactiva un vínculo inactivo, EL SISTEMA lo vuelve activo si el usuario está habilitado, el establecimiento está activo y el par usuario-establecimiento está inactivo. La existencia de otros vínculos activos en otros establecimientos no impide la reactivación. (D-25)
- RF-22: SI un usuario tiene un vínculo activo hacia un establecimiento desactivado, ENTONCES EL SISTEMA lo considera un vínculo activo y lo muestra en el selector; al seleccionarlo responde 403. (D-25)
- RF-23: SI un vínculo está inactivo, ENTONCES EL SISTEMA no lo considera para resolver el establecimiento de la petición ni para autorizar operaciones. (D-25)
- RF-24: CUANDO un usuario necesita operar en otro establecimiento, EL SISTEMA le permite elegir otro vínculo activo; no exige desactivar el vínculo anterior. (D-25)

## Requisitos no funcionales
- **Seguridad:** el aislamiento se aplica por defecto; omitirlo exige justificación escrita que se revisa en la validación. (RS-042)
- **Seguridad:** las respuestas ante recurso inexistente, borrado, ajeno o con identificador mal formado usan el mismo código 404 y el mismo cuerpo; no se exige igualar tiempos. El aviso de establecimiento desactivado no revela motivos ni notas internas. (RS-041, RS-075, RS-076)
- **Rendimiento:** listados y conteos ≤500 ms p95 (RNF-12); el aislamiento y el selector no deben degradar de forma perceptible.
- **Integridad:** desactivar o reactivar un establecimiento o un vínculo no elimina datos ni borra físicamente registros; las transiciones de estado respetan la spec 001.
- **Operación:** no se opera con clientes reales hasta contar con la auditoría de las acciones del operador (spec 005) y el 2FA (spec 004). (D-22, D-15)
- **Auditoría:** las acciones del operador sobre establecimientos y vínculos quedan auditadas según la spec 005. (RS-045)
- **Compatibilidad:** los tests del kit de autenticación siguen en verde.

## Casos límite
- Usuario autenticado sin ningún vínculo activo.
- Usuario con varios vínculos activos en establecimientos distintos: selector, sin bloqueo.
- Vínculo seleccionado que se desactiva: vuelta al selector o al aviso de cuenta sin asignación.
- Establecimiento desactivado propio frente a establecimiento desactivado ajeno: 403 frente a 404.
- Recurso inexistente, borrado, ajeno o con identificador mal formado: mismo 404 y mismo cuerpo.
- Asociación cruzada: una clase del establecimiento A con una sede del establecimiento B se rechaza sin revelar si la sede existe.
- Vínculo activo hacia un establecimiento desactivado: cuenta como activo y aparece en el selector; seleccionarlo produce 403.
- Reactivación de un vínculo cuando el usuario ya tiene otros vínculos activos en otros establecimientos: permitida.
- Cambio de establecimiento sin desactivar el vínculo anterior.
- Desactivar un establecimiento ya desactivado o reactivar uno activo: no cambia nada y se informa.
- Trabajo en segundo plano sin establecimiento: falla de forma permanente, sin reintentos, y queda registrado.
- Trabajo en curso al desactivar el establecimiento: termina; los nuevos no arrancan.
- Tarea global que recorre establecimientos desactivados: los saltea.
- Establecimiento sin vínculos activos: la consola avisa al operador.
- Sesión abierta al desactivar el establecimiento o el vínculo: el acceso cambia desde la petición siguiente.
- Establecimiento de la petición guardado en sesión que ya no coincide con el vínculo activo: se vuelve a comprobar.
- Recurso anidado cuyo padre pertenece a otro establecimiento.
- Consultas de conteo, agregados y exportaciones.
- Operador sobre establecimiento desactivado: solo lectura, reactivación y gestión de vínculos.
- Operador sin vínculo ni establecimiento activo: excepción permitida.

## Fuera de alcance
- Alta de establecimientos, sedes y vínculos (spec 001).
- Registro, inicio de sesión, estados de cuenta y verificación de email (spec 003).
- Roles, permisos y reglas de autorización (spec 004).
- Auditoría de acciones, incluidas las del operador (spec 005).
- Pantallas de gestión de establecimientos, sedes, vínculos y usuarios (specs posteriores).
- Cambio de zona horaria después del alta (spec posterior).
- Migración, backups y recuperación ante desastres.
- Cobro, planes comerciales o facturación del servicio (Fase 3).
- Bloqueo de cuentas y estados de usuario (spec 003): pertenecen a autenticación y sesiones.
- Notas internas del vínculo (spec de alumnos): son datos de gestión de alumnos, no aislamiento.
- Notificaciones y tareas de fondo de negocio (F2): no forman parte del aislamiento de F1.
- Exportaciones y su seguridad (F2): pertenecen a reportes y exportaciones de F2.
- Colisión de UUID: es un evento operativo excepcional ajeno al aislamiento.
- Logs estructurados y alertas (despliegue): son observabilidad operativa, no comportamiento de tenancy.
- Retención y borrado lógico (spec dedicada): es ciclo de vida de datos, no aislamiento.

## Criterios de finalización
- Cada RF tiene al menos una prueba automatizada verificable en verde.
- Existe una prueba de aislamiento reutilizable que cubre los recursos de negocio existentes y se amplía con cada funcionalidad nueva.
- Un identificador ajeno, inexistente, borrado o mal formado produce el mismo 404 con el mismo cuerpo.
- Un establecimiento desactivado propio produce 403 con aviso; uno ajeno produce 404.
- Sin vínculo activo se muestra el aviso y solo se permite cerrar sesión.
- Con varios vínculos activos se muestra el selector y no se bloquea la cuenta.
- La selección del establecimiento se revalida en cada petición y cubre el cambio o desactivación del vínculo seleccionado.
- Desactivar o reactivar un establecimiento conserva sus vínculos y el acceso cambia desde la petición siguiente.
- Reactivar un vínculo no se bloquea por otros vínculos activos en otros establecimientos.
- Los trabajos de un establecimiento desactivado no arrancan; los globales saltean desactivados; los que no tienen establecimiento fallan sin reintentos.
- La suite existente del kit de autenticación sigue en verde.
- Listados y conteos cumplen ≤500 ms p95 (RNF-12).
- La justificación escrita se revisa en la validación.

## Dudas abiertas
Ninguna.
