# Spec 001 — Alta de establecimientos, sedes y vínculos

Estado: borrador

## Contexto y objetivo
El sistema atenderá a varios gimnasios (establecimientos) desde una misma instalación y, a futuro, se comercializará por suscripción. Antes de operar, cada establecimiento necesita existir, puede tener una o más sedes y requiere usuarios vinculados. Esta spec define el alta base, sus invariantes, el estado del establecimiento y los comandos para desactivarlo y reactivarlo. El aislamiento de datos y los efectos de acceso se definen en la spec 002. Orígenes: ADR-003, RS-037, RS-046, RS-066, SRS 7.1, RF-031, RNF-03.

## Usuarios
- **Operador del sistema:** actor que da de alta establecimientos, sedes y vínculos por consola en F1. Su rol y permisos se definen en la spec 004.
- **Usuario de un establecimiento:** usuario que luego operará dentro de un establecimiento. Su registro y autenticación se definen en la spec 003; sus roles y permisos, en la spec 004.

## Historias de usuario
- HU-1. Como operador del sistema, quiero dar de alta un establecimiento con su zona horaria y sus sedes para dejarlo listo para operar.
- HU-2. Como operador del sistema, quiero vincular usuarios a un establecimiento para que puedan operar en él.
- HU-3. Como responsable del producto, quiero que las altas sean válidas y no generen duplicados para evitar datos inconsistentes desde el inicio.

## Definiciones
- **Establecimiento:** cliente del sistema (un gimnasio o grupo de sedes bajo una misma cuenta).
- **Sede:** ubicación física que pertenece a un único establecimiento.
- **Vínculo:** relación entre un usuario y un establecimiento.
- **Vínculo activo:** vínculo habilitado que puede dar acceso al establecimiento. En F1 un usuario no puede tener más de un vínculo activo.
- **Establecimiento activo:** establecimiento habilitado para operar.
- **Establecimiento desactivado:** establecimiento que conserva sus datos pero no permite operar.
- **Transición de estado:** cambio entre activo y desactivado mediante el comando correspondiente.
- **Datos de negocio:** todo dato que pertenece a un establecimiento (alumnos, clases, reservas, planes, sedes, profesores, actividades, membresías, pagos, etc.). Los datos globales son usuarios, textos de consentimiento y definición de permisos; no pertenecen a un establecimiento.
- **Zona horaria:** zona IANA que el establecimiento usa para interpretar sus horarios.

## Requisitos funcionales
- RF-1: CUANDO el operador da de alta un establecimiento con nombre y zona horaria, EL SISTEMA lo registra como activo y le asigna un identificador público no secuencial. (ADR-003, RS-046, SRS 7.1)
- RF-2: SI falta el nombre o la zona horaria no es una zona IANA válida, ENTONCES EL SISTEMA rechaza el alta e indica el motivo. (SRS 7.1)
- RF-3: SI no se indica zona horaria, ENTONCES EL SISTEMA usa `America/Argentina/Buenos_Aires`. (ADR-007)
- RF-4: SI el nombre de un establecimiento coincide con otro sin distinguir mayúsculas/minúsculas ni espacios sobrantes, ENTONCES EL SISTEMA rechaza el alta; los acentos sí distinguen. (Decisión de clarificación de esta spec)
- RF-5: CUANDO se da de alta una sede con nombre, EL SISTEMA la asocia a un único establecimiento y la registra activa por defecto. (RF-031, SRS 7.1)
- RF-6: SI se intenta crear una sede sin establecimiento o con un establecimiento inexistente, ENTONCES EL SISTEMA rechaza el alta. (SRS 7.1)
- RF-7: CUANDO se crea un vínculo entre un usuario y un establecimiento, EL SISTEMA lo registra activo por defecto y no admite dos vínculos para el mismo par usuario-establecimiento. (ADR-003, SRS 7.1)
- RF-8: SI el usuario ya tiene un vínculo activo con otro establecimiento, ENTONCES EL SISTEMA rechaza el nuevo vínculo activo. (Decisión de clarificación de esta spec)
- RF-9: EL SISTEMA permite al operador dar de alta establecimientos, sedes y vínculos por consola en F1; el alta de vínculos durante el registro se rige por la spec 003. (SRS 1.3, ADR-003)
- RF-10: SI una petición intenta crear o modificar un vínculo sin pasar por el alta del operador o por el flujo de registro autorizado, ENTONCES EL SISTEMA rechaza la operación. (RS-037)
- RF-11: CUANDO el operador desactiva un establecimiento activo, EL SISTEMA lo registra como desactivado.
- RF-12: CUANDO el operador reactiva un establecimiento desactivado, EL SISTEMA lo registra como activo.
- RF-13: SI el establecimiento ya está desactivado al desactivar, o ya está activo al reactivar, ENTONCES EL SISTEMA no cambia nada e informa el estado actual.
- RF-14: EL SISTEMA permite al operador desactivar y reactivar establecimientos por consola en F1, con acceso al servidor.

## Requisitos no funcionales
- **Seguridad:** el alta no acepta identificadores internos ni el establecimiento del vínculo desde la petición; los vínculos solo se crean por las vías autorizadas. (RS-037)
- **Seguridad:** en F1, los comandos de desactivar y reactivar se protegen con el acceso al servidor (SSH con llave); el 2FA aplica al inicio de sesión web (spec 004). (D3)
- **Integridad:** las unicidades de nombre de establecimiento, par usuario-establecimiento y vínculo activo se mantienen aunque dos altas ocurran a la vez.
- **Integridad:** las transiciones de estado se validan antes de aplicarse; un estado inválido se rechaza. (RS-066)
- **Compatibilidad:** el alta no debe romper el registro ni el inicio de sesión que ya ofrece el kit de autenticación instalado.

## Casos límite
- Nombre repetido con distinta capitalización o con espacios al inicio, al final o repetidos.
- Nombres que solo difieren en acentos: se consideran distintos.
- Dos altas concurrentes con el mismo nombre de establecimiento o el mismo par usuario-establecimiento.
- Usuario que ya tiene un vínculo activo en otro establecimiento.
- Sede sin establecimiento o con un establecimiento inexistente.
- Establecimiento creado sin sedes: es válido; las sedes se agregan después.
- Vínculo duplicado para el mismo usuario y establecimiento.
- Desactivar un establecimiento ya desactivado.
- Reactivar un establecimiento ya activo.
- Desactivar o reactivar un establecimiento con sedes y vínculos existentes.

## Fuera de alcance
- Aislamiento de datos, establecimiento de la petición y efectos de acceso del ciclo de vida (spec 002).
- Registro, inicio de sesión y verificación de email (spec 003).
- Roles, permisos y reglas de autorización (spec 004).
- Auditoría de altas, incluidas las del operador (spec 005).
- Pantallas de gestión de establecimientos, sedes y vínculos (specs posteriores).
- Cambio de zona horaria después del alta (spec posterior).
- Cobro, planes comerciales o facturación del servicio (Fase 3).

## Criterios de finalización
- Todos los RF tienen test en verde con Pest.
- Se prueba la unicidad de nombre sin distinguir mayúsculas/minúsculas ni espacios sobrantes, y que los acentos distinguen.
- Se prueba que un usuario no puede quedar con más de un vínculo activo.
- Se prueba que una petición no puede crear ni modificar un vínculo por fuera de las vías autorizadas.
- Se prueba que desactivar y reactivar cambian el estado.
- Se prueba que repetir la operación no cambia nada e informa.
- Se prueba que las transiciones no eliminan el establecimiento.
- `php artisan test` y `./vendor/bin/pint` sin errores.

## Dudas abiertas
Ninguna.
