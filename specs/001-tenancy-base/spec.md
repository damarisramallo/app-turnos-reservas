# Spec 001 — Alta de establecimientos, sedes y vínculos

Estado: aprobada

## Contexto y objetivo
El sistema atenderá a varios gimnasios (establecimientos) desde una misma instalación y, a futuro, se comercializará por suscripción. Antes de operar, cada establecimiento necesita existir, tener al menos una sede y requerir usuarios vinculados. El alta de un establecimiento crea automáticamente su sede principal. Esta spec define el alta base, sus invariantes, el estado de establecimientos, sedes y vínculos, y los comandos para desactivarlos y reactivarlos. El aislamiento de datos, la selección del establecimiento cuando un usuario tiene varios vínculos activos y los efectos de acceso se definen en la spec 002. Orígenes: ADR-003, RS-037, RS-046, RS-066, SRS 7.1, RF-031, RNF-03.

## Dependencias
- La spec 002 define el aislamiento, la selección del establecimiento de la petición cuando hay varios vínculos activos y los efectos del ciclo de vida.
- La spec 003 define usuarios, autenticación, estados de cuenta, consentimientos y el alta de vínculos durante el registro.
- La spec 004 define roles, permisos, el operador del sistema y 2FA.
- La spec 005 define la auditoría de las acciones del operador.

## Usuarios
- **Operador del sistema:** actor que da de alta establecimientos, sedes y vínculos por consola en F1. Su rol y permisos se definen en la spec 004.
- **Usuario de un establecimiento:** usuario que luego operará dentro de uno o más establecimientos. Su registro y autenticación se definen en la spec 003; sus roles y permisos, en la spec 004.

## Historias de usuario
- HU-1. Como operador del sistema, quiero dar de alta un establecimiento con su zona horaria y su sede principal para dejarlo listo para operar.
- HU-2. Como operador del sistema, quiero vincular usuarios a un establecimiento para que puedan operar en él.
- HU-3. Como responsable del producto, quiero que las altas sean válidas y no generen duplicados para evitar datos inconsistentes desde el inicio.
- HU-4. Como operador del sistema, quiero desactivar y reactivar establecimientos, sedes y vínculos sin perder datos ni historial.

## Definiciones
- **Establecimiento:** cliente del sistema (un gimnasio o grupo de sedes bajo una misma cuenta).
- **Sede:** ubicación física que pertenece a un único establecimiento.
- **Sede principal:** sede activa creada automáticamente en el alta del establecimiento. No existe una marca `is_main` y no se crea otra automáticamente si se desactiva.
- **Sede activa:** sede habilitada para operar.
- **Sede inactiva:** sede que conserva sus datos pero no está habilitada para operar.
- **Vínculo:** relación entre un usuario y un establecimiento.
- **Vínculo activo:** vínculo habilitado que da acceso a su establecimiento. Un usuario puede tener varios vínculos activos en establecimientos distintos, con máximo uno por par usuario-establecimiento.
- **Vínculo inactivo:** vínculo deshabilitado que no da acceso.
- **Establecimiento activo:** establecimiento habilitado para operar.
- **Establecimiento desactivado:** establecimiento que conserva sus datos; sus efectos de acceso se definen en la spec 002.
- **Transición de estado:** cambio entre activo e inactivo mediante el comando correspondiente.
- **Datos de negocio:** todo dato que pertenece a un establecimiento (alumnos, clases, reservas, planes, sedes, profesores, actividades, membresías, pagos, etc.). Los datos globales son usuarios, textos y consentimientos de plataforma y definición de permisos; los consentimientos específicos de un gimnasio pertenecen al establecimiento.
- **Zona horaria:** zona IANA que el establecimiento usa para interpretar sus horarios.

## Requisitos funcionales
- RF-1: CUANDO el operador da de alta un establecimiento con nombre, zona horaria opcional y datos de su sede principal, EL SISTEMA registra el establecimiento activo, le asigna un identificador público UUID y crea en la misma transacción una sede principal activa. (ADR-003, RS-046, SRS 7.1)
- RF-2: SI falta el nombre del establecimiento, el nombre supera 255 caracteres, la zona horaria no es IANA válida, falta la dirección de la sede principal o el nombre de sede indicado no es válido, ENTONCES EL SISTEMA rechaza el alta e indica el motivo. (SRS 7.1)
- RF-3: SI no se indica zona horaria, ENTONCES EL SISTEMA usa `America/Argentina/Buenos_Aires`. (ADR-007)
- RF-4: SI el nombre normalizado de un establecimiento coincide con otro, ENTONCES EL SISTEMA rechaza el alta. La normalización aplica minúsculas y colapsa espacios sobrantes; los acentos distinguen. (Decisión de clarificación de esta spec)
- RF-5: CUANDO se da de alta una sede adicional con nombre y dirección, EL SISTEMA la asocia a un establecimiento activo y la registra activa. El nombre es único por establecimiento sin distinguir mayúsculas ni espacios sobrantes; los acentos distinguen. (RF-031, SRS 7.1)
- RF-6: SI se intenta crear una sede sin nombre o dirección, con un establecimiento inexistente o inactivo, o con un nombre repetido en el mismo establecimiento, ENTONCES EL SISTEMA rechaza el alta. (SRS 7.1)
- RF-7: CUANDO se crea un vínculo entre un usuario habilitado y un establecimiento activo, EL SISTEMA lo registra activo por defecto y no admite dos vínculos para el mismo par usuario-establecimiento. (ADR-003, SRS 7.1)
- RF-8: EL SISTEMA permite que un usuario tenga varios vínculos activos en establecimientos distintos, con máximo uno por par usuario-establecimiento. (Decisión de clarificación de esta spec)
- RF-9: EL SISTEMA permite al operador dar de alta establecimientos, sedes y vínculos por consola en F1; el alta de vínculos durante el registro se rige por la spec 003. (SRS 1.3, ADR-003)
- RF-10: SI una petición intenta crear o modificar un vínculo sin pasar por el alta del operador o por el flujo de registro autorizado, ENTONCES EL SISTEMA rechaza la operación. En F1 no existe una ruta HTTP para crear o modificar vínculos. (RS-037)
- RF-11: CUANDO el operador desactiva un establecimiento activo, EL SISTEMA lo registra como desactivado.
- RF-12: CUANDO el operador reactiva un establecimiento desactivado, EL SISTEMA lo registra como activo.
- RF-13: SI la entidad ya está en el estado solicitado al desactivar o reactivar, ENTONCES EL SISTEMA no cambia nada, no actualiza `updated_at`, no genera una transición nueva e informa el estado actual con código 0.
- RF-14: EL SISTEMA permite al operador desactivar y reactivar establecimientos por consola en F1, con acceso al servidor.
- RF-15: CUANDO el operador desactiva una sede activa, EL SISTEMA la registra como inactiva conservando sus datos e historial. Se permite que todas las sedes queden inactivas, conservando al menos una sede registrada.
- RF-16: CUANDO el operador reactiva una sede inactiva y su establecimiento está activo, EL SISTEMA la registra como activa conservando sus datos e historial.
- RF-17: CUANDO el operador desactiva un vínculo activo, EL SISTEMA lo registra como inactivo y le quita el acceso al establecimiento desde la petición siguiente.
- RF-18: CUANDO el operador reactiva un vínculo inactivo, EL SISTEMA lo registra como activo si el usuario está habilitado, el establecimiento está activo y el par usuario-establecimiento está inactivo. La existencia de otros vínculos activos en otros establecimientos no impide la reactivación.

## Requisitos no funcionales
- **Seguridad:** en F1, las operaciones de alta y ciclo de vida se ejecutan por consola con acceso SSH y llave; no existen rutas HTTP de alta. (D3)
- **Seguridad:** el alta no acepta identificadores internos ni campos del servidor desde la entrada; los vínculos solo se crean por las vías autorizadas. (RS-037, RS-062)
- **Seguridad:** en F1, el 2FA aplica al inicio de sesión web y se define en la spec 004. (D3, D-15)
- **Integridad:** el nombre normalizado de establecimiento es único; el nombre normalizado de sede es único por establecimiento; el par usuario-establecimiento es único. No existe un índice de vínculo activo único global. (SRS 7.3, RNF-04)
- **Integridad:** las unicidades se mantienen aunque dos altas ocurran a la vez; las FKs usan `RESTRICT` y no se borran físicamente registros con historial. (RNF-04, RS-147)
- **Integridad:** las transiciones de estado se validan antes de aplicarse y son idempotentes. (RS-066)
- **Operación:** no se opera con clientes reales hasta contar con 2FA (spec 004) y auditoría del operador (spec 005). (D-15)
- **Compatibilidad:** el alta no debe romper el registro ni el inicio de sesión que ya ofrece el kit de autenticación instalado.

## Casos límite
- Nombre de establecimiento repetido con distinta capitalización o con espacios al inicio, al final o repetidos.
- Nombres que solo difieren en acentos: se consideran distintos.
- Dos altas concurrentes con el mismo nombre de establecimiento.
- Establecimiento creado sin sedes adicionales: es válido porque la sede principal se crea automáticamente.
- Sede principal desactivada: el establecimiento conserva la sede y no se crea otra automáticamente.
- Todas las sedes inactivas: se conserva al menos una sede registrada; los efectos operativos pertenecen a una spec posterior.
- Sede adicional sin nombre o dirección, o con nombre repetido en el establecimiento.
- Sede adicional con establecimiento inexistente o inactivo.
- Reactivación de sede cuando el establecimiento está inactivo.
- Usuario que ya tiene un vínculo activo en otro establecimiento: puede crear otro vínculo activo en un establecimiento distinto.
- Vínculo duplicado para el mismo usuario y establecimiento.
- Usuario bloqueado o suspendido: se rechaza el vínculo activo; los estados se definen en la spec 003.
- Vínculo inactivo que se reactiva mientras el usuario tiene otros vínculos activos en otros establecimientos.
- Desactivar un establecimiento ya desactivado, una sede ya inactiva o un vínculo ya inactivo.
- Reactivar un establecimiento ya activo, una sede ya activa o un vínculo ya activo.
- Fallo al crear la sede principal: se revierte el alta completa del establecimiento.
- Desactivar o reactivar un establecimiento con sedes y vínculos existentes.

## Fuera de alcance
- Aislamiento de datos, establecimiento de la petición, selección entre varios vínculos activos y efectos de acceso del ciclo de vida (spec 002).
- Registro, inicio de sesión, estados de cuenta y consentimientos (spec 003).
- Roles, permisos, operador del sistema y 2FA (spec 004).
- Auditoría de altas y cambios de estado, incluidas las del operador (spec 005).
- Pantallas de gestión de establecimientos, sedes y vínculos (specs posteriores).
- Edición de nombre o zona horaria de un establecimiento después del alta (spec posterior).
- Edición de nombre o dirección de una sede (spec posterior).
- Marca `is_main` o cambio de sede principal (no existe).
- `slug` y configuración general del establecimiento (spec posterior).
- Notas internas del vínculo (spec de alumnos).
- Efectos operativos de que todas las sedes estén inactivas (spec posterior).
- Cobro, planes comerciales o facturación del servicio (Fase 3).

## Criterios de finalización
- Todos los RF tienen test en verde con Pest.
- Se prueba que el alta crea establecimiento y sede principal activa en una sola transacción, y que un fallo de la sede revierte el alta.
- Se prueba el nombre de sede por defecto y la dirección obligatoria de la sede principal.
- Se prueba la unicidad de nombre de establecimiento y de sede por establecimiento, sin distinguir mayúsculas ni espacios, y que los acentos distinguen.
- Se prueba que un usuario puede tener varios vínculos activos en establecimientos distintos y solo uno por par.
- Se prueba que un usuario bloqueado o suspendido no recibe un vínculo activo.
- Se prueba que una petición no puede crear ni modificar un vínculo por fuera de las vías autorizadas y que no hay ruta HTTP de alta.
- Se prueba que desactivar y reactivar establecimientos, sedes y vínculos cambia el estado.
- Se prueba que repetir la operación no cambia nada, no actualiza `updated_at` y no genera una transición nueva.
- Se prueba que las transiciones no eliminan datos ni registros.
- Se prueba la concurrencia de nombres y de vínculos en PostgreSQL.
- `php artisan test` y `./vendor/bin/pint` sin errores.

## Dudas abiertas
Ninguna.
