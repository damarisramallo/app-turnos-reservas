# SRS — Sistema de Turnos y Reservas

*Especificación de requisitos de software · v0.1 · Noviembre 2026* *Stack: Laravel + PostgreSQL + Git, desarrollo asistido con OpenCode*

---

## 1. Introducción

### 1.1 Propósito

Definir de forma técnica y verificable el sistema de gestión de turnos y reservas para gimnasios, boxes de CrossFit, estudios funcionales y academias con clases de cupo limitado. Este documento sirve como contexto único para el desarrollo asistido por IA: cada requisito tiene un ID estable (RF-xxx, RN-xx, RNF-xx, CA-xx) para poder referenciarlo en prompts, commits y tests.

### 1.2 Alcance

Dos módulos: **App del alumno** (responsive/PWA) y **Panel de administración**. Diseñado multiestablecimiento desde el día uno (futuro SaaS).

### 1.3 Prioridad por fase

- **\[F1\] Núcleo (MVP):** tenancy y auth, alumnos, membresías/créditos, agenda (actividades, sedes, profesores, horarios), motor de reservas (reserva, cancelación, lista de espera, asistencia manual), auditoría.
- **\[F2\]:** notificaciones automáticas, turnos fijos, penalizaciones, QR, reportes, comunicados.
- **\[F3\]:** chat, importación masiva, facturación SaaS, login social avanzado, extras.

> Orden de construcción recomendado: tu núcleo (reservas, agenda, alumnos, membresías) es correcto, pero el motor de reservas **depende** de los otros tres. Conviene armar primero el esqueleto de alumnos + agenda + planes (modelos y CRUD mínimo) y luego el motor encima, con tests de concurrencia desde el inicio.

### 1.4 Decisiones de arquitectura

| Tema | Decisión |
| --- | --- |
| Multitenancy | Una sola base, columna `establishment_id` en toda tabla de negocio, global scope de Eloquent. Sedes (`venues`) dentro de un establecimiento. |
| Concurrencia | Transacción + `SELECT ... FOR UPDATE` sobre la fila de `class_sessions` + índice único parcial `(class_session_id, user_id)` para reservas activas. |
| Agenda | Plantillas recurrentes (`schedule_templates`) que **generan** sesiones concretas (`class_sessions`) en un horizonte móvil (ej. 8 semanas) con un job diario. Las reservas siempre apuntan a una sesión concreta. |
| Créditos | Libro de movimientos (`membership_credit_movements`): el saldo es la suma, nunca un número editable a mano. |
| Tiempo | Todo en UTC en DB; cada establecimiento tiene su zona (por defecto `America/Argentina/Buenos_Aires`). |
| Borrado | Soft delete / desactivación; nunca borrar físicamente alumnos con historial. |
| Roles | `spatie/laravel-permission` (permisos editables por rol y por establecimiento). |
| Auth | Laravel Fortify o Breeze + Socialite (Google). Verificación de email obligatoria. |
| Colas/Cron | Queue (database o Redis) + Scheduler para notificaciones, expiración de lista de espera y generación de sesiones. |
| Auditoría | Tabla `audit_logs` con valores antes/después (JSON), alimentada por observers/servicios. |
| Código | Lógica del motor en servicios/acciones (`BookClass`, `CancelReservation`, `PromoteWaitlist`), no en controladores. |

### 1.5 Glosario

- **Sesión:** una clase concreta con fecha y hora. **Plantilla:** regla recurrente que genera sesiones.
- **Plan:** producto vendible (ej. 8 clases/mes). **Membresía:** plan asignado a un alumno con vigencia y saldo.
- **Crédito:** unidad de clase descontable de una membresía.

---

## 2. Roles y permisos

Roles: Superadmin, Administrador, Recepcionista, Profesor, Alumno. Los permisos son configurables; esta es la matriz por defecto.

| Acción | Super | Admin | Recep. | Prof. | Alumno |
| --- | :-: | :-: | :-: | :-: | :-: |
| Gestionar establecimientos | ✓ | – | – | – | – |
| Gestionar sedes | ✓ | ✓ (de su establecimiento) | – | – | – |
| Configurar reglas de reservas | ✓ | ✓ | – | – | – |
| Gestionar actividades y agenda | ✓ | ✓ | ver | ver sus clases | ver |
| Gestionar planes y precios | ✓ | ✓ | – | – | – |
| Asignar plan / registrar pago | ✓ | ✓ | ✓ | – | – |
| Alta/edición de alumnos | ✓ | ✓ | ✓ | – | su perfil |
| Reservar/cancelar para otro | ✓ | ✓ | ✓ | – | – |
| Reservar/cancelar propias | – | – | – | – | ✓ |
| Marcar asistencia | ✓ | ✓ | ✓ | sus clases | – |
| Revertir penalización / excepciones | ✓ | ✓ | – | – | – |
| Ver auditoría | ✓ | ✓ | – | – | – |
| Reportes | ✓ | ✓ | básicos | sus clases | – |
| Comunicados | ✓ | ✓ | – | – | leer |

---

## 3. Requisitos funcionales

### 3.1 Registro y autenticación

- **RF-001** \[F1\] Registro con nombre, apellido, email, teléfono, contraseña y fecha de nacimiento.
- **RF-002** \[F1\] El email es único por usuario (insensible a mayúsculas); un identificador único (UUID) por usuario.
- **RF-003** \[F1\] Verificación de email; sin verificar no puede reservar.
- **RF-004** \[F1\] Login con email y contraseña; logout.
- **RF-005** \[F3\] Login con Google (vincula por email verificado).
- **RF-006** \[F1\] Recuperación de contraseña por enlace con expiración.
- **RF-007** \[F1\] Aceptación de términos y condiciones, versionada y con fecha/IP.
- **RF-008** \[F1\] Consentimiento/declaración de salud cuando el establecimiento lo exija, versionado.
- **RF-009** \[F1\] Edición de datos personales y cambio de contraseña.
- **RF-010** \[F1\] Bloqueo/desactivación de cuenta por admin; un usuario bloqueado no puede iniciar sesión.
- **RF-011** \[F2\] Solicitud de baja de cuenta (genera pedido para el admin; no borra historial).

### 3.2 Alumnos (admin)

- **RF-020** \[F1\] Alta manual de alumnos; edición de datos.
- **RF-021** \[F1\] Búsqueda por nombre, apellido, email o teléfono.
- **RF-022** \[F1\] Ficha del alumno: datos, membresías, reservas, asistencias, cancelaciones, ausencias, consentimientos, fecha de alta, última actividad.
- **RF-023** \[F1\] Activar, desactivar y suspender alumnos.
- **RF-024** \[F1\] Observaciones internas (no visibles al alumno).
- **RF-025** \[F3\] Importar alumnos desde CSV/Excel con vista previa y reporte de errores.
- **RF-026** \[F2\] Exportar listado de alumnos (CSV/Excel).

### 3.3 Actividades, sedes y profesores

- **RF-030** \[F1\] CRUD de actividades: nombre, descripción, duración, capacidad máxima, sede, requiere membresía, permite lista de espera, anticipación mínima/máxima de reserva, requisitos. Desactivar en lugar de eliminar.
- **RF-031** \[F1\] CRUD de sedes de un establecimiento. El alta de un establecimiento crea su sede principal; en F1 la spec 001 cubre alta, desactivación y reactivación; la edición se difiere a una spec posterior.
- **RF-032** \[F1\] CRUD de profesores; asignar actividades; desactivar.
- **RF-033** \[F2\] Disponibilidad y licencias de profesores.
- **RF-034** \[F1\] Impedir que un profesor quede en dos sesiones superpuestas (salvo permiso explícito).

### 3.4 Agenda y horarios

- **RF-040** \[F1\] Crear sesiones individuales.
- **RF-041** \[F1\] Crear plantillas recurrentes: días de semana, hora inicio/fin, actividad, profesor, cupo, sede, vigencia desde/hasta.
- **RF-042** \[F1\] Generación automática de sesiones desde plantillas en horizonte móvil, idempotente.
- **RF-043** \[F1\] Editar una sesión: modo **solo esta** o **esta y las futuras** (obligatorio al tocar una sesión recurrente).
- **RF-044** \[F1\] Cancelar una sesión (dispara RN-12 y notificaciones).
- **RF-045** \[F2\] Duplicar horarios, feriados/excepciones, bloqueo de franjas.
- **RF-046** \[F1\] Vista semanal y diaria con filtros por actividad, profesor y sede.
- **RF-047** \[F1\] Cambiar horario de una sesión con reservas: se conservan las reservas y se notifica (RN-13).

### 3.5 Membresías y planes

- **RF-060** \[F1\] CRUD de planes: nombre, precio, duración, cantidad de clases (o ilimitado), restricciones horarias, actividades habilitadas.
- **RF-061** \[F1\] Asignar, renovar y suspender membresías a alumnos.
- **RF-062** \[F1\] Estados: pendiente de pago, activa, suspendida, vencida.
- **RF-063** \[F1\] Saldo calculado desde el libro de movimientos (`grant`, `consume`, `refund`, `adjust`, `expire`).
- **RF-064** \[F1\] Política configurable de descuento: al reservar o al asistir.
- **RF-065** \[F1\] Registrar pagos y pagos pendientes (manual; sin pasarela en MVP).
- **RF-066** \[F1\] Excepción manual del admin para reservar sin plan válido, con motivo y auditoría.
- **RF-067** \[F2\] Alertas de vencimiento y historial de renovaciones.

### 3.6 Reservas

- **RF-080** \[F1\] Reservar desde el calendario y desde el detalle de clase, con diálogo de confirmación.
- **RF-081** \[F1\] Validaciones previas: cupo, membresía/autorización, duplicado, solapamiento, ventana de anticipación, máximos diarios/futuros, alumno activo y verificado.
- **RF-082** \[F1\] Estados de reserva: `pending`, `confirmed`, `waitlisted`, `cancelled`, `attended`, `absent`, `rejected`.
- **RF-083** \[F1\] Confirmación automática o aprobación manual (configurable).
- **RF-084** \[F1\] Admin/recepción reserva manualmente para un alumno, cambia de horario o cancela.
- **RF-085** \[F1\] Registrar quién y cuándo hizo cada cambio.
- **RF-086** \[F1\] Vista rápida de clase: capacidad, inscriptos, disponibles, alumnos, asistencia, lista de espera.
- **RF-087** \[F2\] Exportar reservas.

### 3.7 Cancelación

- **RF-100** \[F1\] El alumno cancela su reserva si está dentro del plazo (configurable); se muestra hasta cuándo puede cancelar.
- **RF-101** \[F1\] Confirmación previa; cupo liberado automáticamente y crédito devuelto si corresponde.
- **RF-102** \[F1\] Cancelación tardía: aplica la regla configurada (RN-07).
- **RF-103** \[F1\] Registrar quién canceló, cuándo y desde dónde (alumno/admin/sistema).

### 3.8 Lista de espera

- **RF-110** \[F1\] Anotarse en clase completa si la actividad lo permite; orden FIFO y posición visible.
- **RF-111** \[F1\] Al liberarse un lugar, se ofrece al primero con plazo máximo para confirmar (ej. 15 min).
- **RF-112** \[F1\] El usuario acepta o rechaza; si rechaza o vence, pasa al siguiente (job programado).
- **RF-113** \[F1\] No ofrecer lugar a quien no cumple validaciones (ej. sin saldo); saltar al siguiente.

### 3.9 Asistencia y check-in

- **RF-120** \[F1\] Marcar asistencia manual (Presente/Ausente) desde la vista de clase, por recepción, profesor o admin.
- **RF-121** \[F1\] Registrar quién y cuándo modificó la asistencia; permitir corregir.
- **RF-122** \[F2\] Check-in por QR: ver sección 7.4.
- **RF-123** \[F2\] Detección de alumnos que reservan y no asisten.

### 3.10 Turnos fijos

- **RF-130** \[F2\] Asignar turno fijo (días/horario/vigencia) a un alumno; generar reservas automáticamente respetando capacidad y vencimiento de la membresía.
- **RF-131** \[F2\] Suspender/cancelar turno fijo; ver lugares ocupados por fijos.

### 3.11 Penalizaciones

- **RF-140** \[F2\] Reglas configurables: registrar falta, máximo de ausencias, descuento de crédito, suspensión.
- **RF-141** \[F2\] Revertir penalización con motivo justificado y auditoría.

### 3.12 Notificaciones y comunicación

- **RF-150** \[F2\] Notificaciones automáticas (email e in-app): reserva confirmada/cancelada, recordatorio, cambio de horario, clase cancelada, lugar disponible, plan por vencer/vencido, renovación.
- **RF-151** \[F2\] Historial de notificaciones, marcar como leídas, preferencias por usuario.
- **RF-152** \[F2\] Comunicados: crear, editar, eliminar, programar, estado de lectura.
- **RF-153** \[F3\] Mensajes privados y chat con administración.

### 3.13 Configuración y reglas

- **RF-160** \[F1\] Pantalla de reglas sin tocar código: anticipación máx./mín., plazo de cancelación, máx. reservas futuras y diarias, lista de espera, confirmación automática, política de descuento, tiempo de confirmación en espera, reserva con plan vencido, umbral de «pocos lugares».

### 3.14 Auditoría y reportes

- **RF-170** \[F1\] Registrar creación/modificación de clases, horarios, reservas, membresías y asistencias con valor anterior y posterior.
- **RF-171** \[F2\] Reportes: reservas, asistencias, ausencias, cancelaciones, activos/inactivos, clases más y menos ocupadas, ocupación promedio, rendimiento por profesor, vencimientos, renovaciones; exportación CSV/Excel.
- **RF-172** \[F1\] Dashboard admin: alumnos totales/activos/vencidos, reservas y clases del día, clases completas, cupos libres, asistencias, ausencias, cancelaciones, próximos vencimientos.

---

## 4. Pantallas

### 4.1 App del alumno

1. **Login / Registro / Recuperar contraseña** — formularios, T&C, consentimiento, verificación de email.
2. **Inicio** — tarjeta principal «Reservá tu próxima clase» con créditos y vencimiento; próxima clase (día, hora, profesor); estado del plan; notificaciones pendientes; últimas reservas; novedades.
3. **Agenda** — columnas por día (hoy/mañana + scroll), tarjeta por clase con hora, actividad, profesor; color según estado (reservada, completa, disponible, cancelada); filtro flotante por actividad/profesor/sede.
4. **Detalle de clase** — actividad, fecha, hora, profesor, sede, duración, descripción, «X de N lugares disponibles», lista de anotados. Botón según estado: *Reservar*, *Anotarme en lista de espera*, *Cancelar turno* (con aviso del plazo), *Aceptar lugar*.
5. **Mis reservas** — pestañas Próximas / Anteriores / Canceladas; QR cuando aplique.
6. **Mi plan** — plan, inicio, vencimiento, clases disponibles/usadas, restricciones, estado, historial de renovaciones.
7. **Notificaciones y novedades.**
8. **Perfil** — datos, foto opcional, consentimientos, preferencias de notificación, contraseña, solicitud de baja.

### 4.2 Panel de administración

1. **Dashboard** — métricas (RF-172), clases de hoy con barra de ocupación, usuarios pendientes de activar, paquetes por vencer.
2. **Agenda semanal** — grilla por día, filtros, crear clase, editar (solo esta / serie), cancelar.
3. **Vista de clase** — encabezado con capacidad/presentes/reservas/ausentes; tarjetas de alumnos con acciones Presente, Ausente, Cancelar; anotar persona; lista de espera.
4. **Socios** — contadores (activos, vencidos, pendientes, nuevos), buscador, alta manual.
5. **Ficha del socio** — pestañas: datos, plan, reservas, asistencia, observaciones, consentimientos, auditoría.
6. **Planes y membresías** — tabla de paquetes activos (socio, plan, turnos usados, desde, vencimiento, estado), nuevo paquete, pagos.
7. **Actividades / Sedes / Profesores** — CRUD.
8. **Turnos fijos** \[F2\], **Reportes** \[F2\], **Comunicados** \[F2\].
9. **Reglas de reservas** (RF-160) y **Roles y permisos**.
10. **Auditoría** — filtros por entidad, usuario y fecha; diff antes/después.

---

## 5. Reglas de negocio

- **RN-01 Último cupo.** Con dos intentos simultáneos sobre el último lugar, solo uno queda confirmado; el otro recibe la opción de lista de espera.
- **RN-02 Plan requerido.** Sin membresía activa no se reservan actividades que la requieren.
- **RN-03 Plan vencido.** Bloquea reservas nuevas (salvo regla configurada o excepción de admin).
- **RN-04 Saldo.** Un plan con límite no permite reservar por encima del saldo (considerando política de descuento).
- **RN-05 Duplicado.** No se permite una segunda reserva activa para la misma sesión ni para sesiones solapadas del mismo alumno.
- **RN-06 Límites.** Se respetan máximo de reservas futuras, reservas diarias y ventana de anticipación mín./máx.
- **RN-07 Cancelación.** A tiempo: libera cupo y devuelve crédito. Tardía: aplica la regla (sin devolución, falta, o descuento). Después del inicio de clase: queda como ausente.
- **RN-08 Clase completa.** Si la actividad lo permite, se ofrece lista de espera.
- **RN-09 Liberación.** Cada cupo liberado dispara la promoción del siguiente en espera.
- **RN-10 Ausencia.** Reserva confirmada sin asistencia registrada al cierre de la clase pasa a `absent` y dispara penalización.
- **RN-11 Descuento de crédito.** Según política: al reservar (devolución al cancelar a tiempo) o al marcar asistencia.
- **RN-12 Clase cancelada.** Cancela todas sus reservas (y entradas en espera), devuelve créditos y notifica a los afectados.
- **RN-13 Cambio de horario.** Las reservas se conservan; se notifica y se permite cancelar sin penalidad en una ventana configurable.
- **RN-14 Vencimiento posterior.** Si el plan vence después de reservar, la reserva sigue válida si fue hecha mientras el plan estaba vigente (valor por defecto, configurable).
- **RN-15 Profesor.** No puede estar en sesiones superpuestas salvo permiso explícito.
- **RN-16 Eliminación.** Alumnos con historial solo se desactivan.
- **RN-17 Fijos.** Las reservas generadas por turnos fijos no exceden la capacidad ni la vigencia del plan.
- **RN-18 Auditoría.** Toda operación crítica deja registro con actor, fecha y diff.
- **RN-19 Capacidad.** Una sesión nunca tiene más reservas activas (`confirmed`, `pending`, `attended`) que su cupo.

---

## 6. Flujos

### 6.1 Flujo de reserva

1. El alumno abre el detalle de una sesión y pulsa **Reservar**; la app muestra el diálogo de confirmación.
2. `POST /sessions/{id}/reservations` inicia una transacción.
3. Se bloquea la fila de la sesión (`FOR UPDATE`).
4. Se validan: usuario activo y verificado → sesión `scheduled` y no iniciada → ventana de anticipación → duplicado/solapamiento → membresía válida y saldo → límites diarios y futuros.
5. Se cuentan reservas activas. **Si hay cupo:** se crea la reserva (`confirmed`, o `pending` si hay aprobación manual); si la política es «al reservar», se registra el movimiento `consume`.
6. **Si no hay cupo:** si la actividad permite espera, se ofrece anotarse (`waitlisted` con posición); si no, se rechaza con mensaje.
7. Se registra auditoría y se encola la notificación de confirmación.
8. Commit; la respuesta devuelve estado de la reserva, cupos actualizados y plazo de cancelación.
9. Cualquier fallo de validación hace rollback y devuelve un código de error entendible (`NO_MEMBERSHIP`, `FULL`, `DUPLICATE`, `LIMIT_REACHED`, etc.).

### 6.2 Flujo de cancelación

1. El alumno abre su reserva y pulsa **Cancelar turno**; ve el plazo y la consecuencia (a tiempo / tardía) antes de confirmar.
2. Transacción: se bloquea la sesión y se verifica que la reserva sea cancelable (estado `confirmed`/`pending`/`waitlisted`).
3. Se evalúa el plazo: **a tiempo** → estado `cancelled`, `refund` del crédito si se había consumido. **Tardía** → estado `cancelled` con marca `late`, se aplica la regla configurada (RN-07). **Ya iniciada** → no cancelable; queda como ausente al cierre.
4. Se registra quién canceló, cuándo y origen; se escribe auditoría.
5. Se libera el cupo y se ejecuta la promoción de lista de espera: se ofrece al primero elegible con `expires_at`.
6. Se notifica al alumno (cancelación) y al candidato de la espera (lugar disponible).
7. Un job revisa ofertas vencidas: marca `expired` y ofrece al siguiente; si nadie acepta, el cupo queda libre.

### 6.3 Aceptación de lugar en espera

El alumno recibe notificación → acepta dentro del plazo → se repiten validaciones de la reserva (RN-02 a RN-06) → pasa a `confirmed`. Si rechaza o vence, se pasa al siguiente.

### 6.4 Check-in (F2)

Opción recomendada: **marcado manual desde la vista de clase** en F1 (un toque por alumno, como en las referencias). Para F2, dos alternativas: (a) QR personal de la reserva escaneado por recepción/profesor, o (b) QR fijo por sede que el alumno escanea con su celular (más eficiente: no requiere dispositivo de lectura del staff y valida por geolocalización/ventana horaria). Ambas validan reserva vigente, un solo uso, y registran fecha/hora y actor.

---

## 7. Modelo de datos

Convenciones: PK `id` (bigint) y `uuid` público; `establishment_id` en toda tabla de negocio; `created_at`, `updated_at`, `deleted_at` donde aplique; fechas en UTC.

### 7.1 Entidades

- **establishments**: nombre, nombre\_normalizado, slug, timezone, estado, configuración general. `slug` y configuración general se definen en una spec posterior.
- **venues** (sedes): establishment\_id, nombre, nombre\_normalizado, dirección (obligatoria). El alta del establecimiento crea la sede principal; el nombre es único por establecimiento y la sede puede desactivarse o reactivarse.
- **users**: email (único), password, nombre, apellido, teléfono, fecha de nacimiento, estado (`active`/`suspended`/`blocked`/`pending_deletion`), email\_verified\_at, google\_id, last\_login\_at.
- **establishment\_user** (membresía de usuario en un establecimiento): user\_id, establishment\_id, role, estado, notas internas, fecha de alta. Único `(user_id, establishment_id)`. Un usuario puede tener varios vínculos activos en establecimientos distintos. `role` se define en la spec 004; las notas internas, en la spec de alumnos; la fecha de alta usa `created_at`.
- **roles / permissions** (spatie, con scope de establecimiento).
- **consent\_documents**: tipo (`terms`, `health`), versión, texto. **user\_consents**: user\_id, document\_id, aceptado\_en, ip, scope (`platform`/`establishment`), establishment\_id (nullable). Los consentimientos de plataforma son globales; los específicos pertenecen al establecimiento.
- **instructors**: establishment\_id, user\_id (opcional), nombre, estado. **instructor\_unavailabilities**: rango de fechas, motivo.
- **activities**: nombre, descripción, duración, capacidad por defecto, requiere\_membresía, permite\_espera, anticipación\_min/max, requisitos, estado.
- **activity\_instructor** (pivot).
- **schedule\_templates**: activity\_id, venue\_id, instructor\_id, días de semana, hora inicio/fin, capacidad, valid\_from, valid\_until, estado.
- **class\_sessions**: establishment\_id, template\_id (nullable), activity\_id, venue\_id, instructor\_id, starts\_at, ends\_at, capacity, estado (`scheduled`/`cancelled`/`finished`), `is_exception`, cancelled\_by/at/reason.
- **plans**: nombre, precio, duración\_días, cantidad\_clases (nullable = ilimitado), restricciones horarias (JSON), estado. **plan\_activity** (actividades habilitadas).
- **memberships**: user\_id, plan\_id, starts\_on, ends\_on, estado (`pending_payment`/`active`/`suspended`/`expired`), clases\_incluidas.
- **membership\_credit\_movements**: membership\_id, tipo (`grant`/`consume`/`refund`/`adjust`/`expire`), cantidad, reservation\_id (nullable), motivo, actor\_id.
- **payments**: membership\_id, monto, método, estado (`pending`/`paid`/`void`), pagado\_en, registrado\_por.
- **reservations**: class\_session\_id, user\_id, membership\_id (nullable), estado, origen (`user`/`admin`/`fixed`/`waitlist`), `cancelled_at`, `cancelled_by`, `cancel_type` (`on_time`/`late`/`by_admin`/`class_cancelled`), `checked_in_at`, `checked_in_by`, `qr_token`, `booked_by`.
- **waitlist\_entries**: class\_session\_id, user\_id, posición, estado (`waiting`/`offered`/`accepted`/`declined`/`expired`/`cancelled`), offered\_at, expires\_at.
- **fixed\_bookings** \[F2\]: user\_id, activity/plantilla, días, hora, vigencia, estado.
- **penalties** \[F2\]: user\_id, reservation\_id, tipo (`absence`/`late_cancel`), efecto, revertida\_por, motivo\_reversión.
- **booking\_rules**: establishment\_id, clave, valor (JSON) o columnas tipadas.
- **notifications** y **announcements** (+ `announcement_reads`) \[F2\].
- **audit\_logs**: establishment\_id, actor\_id, acción, auditable\_type/id, old\_values (JSON), new\_values (JSON), ip, created\_at.

### 7.2 Relaciones principales

- establishment 1—N venues, activities, instructors, plans, class\_sessions, reservations.
- user N—N establishment (vía establishment\_user).
- activity 1—N schedule\_templates 1—N class\_sessions (template nullable).
- class\_session 1—N reservations; 1—N waitlist\_entries.
- user 1—N memberships; membership N—1 plan; membership 1—N credit\_movements y payments.
- reservation N—1 membership; 1—N credit\_movements (trazabilidad del consumo).
- instructor 1—N class\_sessions y templates.

### 7.3 Restricciones e índices clave

- `UNIQUE (class_session_id, user_id) WHERE status IN ('pending','confirmed','waitlisted','attended')` — evita duplicados (RN-05).
- `UNIQUE (lower(email))` en users.
- `UNIQUE (name_normalized)` en establishments y `UNIQUE (establishment_id, name_normalized)` en venues.
- `UNIQUE (user_id, establishment_id)` en establishment\_user.
- `INDEX (establishment_id, starts_at)` y `(instructor_id, starts_at, ends_at)` en class\_sessions; evitar solapes de profesor con `EXCLUDE USING gist` sobre `tstzrange` (requiere `btree_gist`).
- `INDEX (user_id, status)` y `(class_session_id, status)` en reservations.
- `CHECK (capacity >= 0)`; la capacidad se valida en servicio bajo bloqueo (RN-19).
- FKs con `RESTRICT`; sin `CASCADE` sobre datos con historial.
- Saldo de membresía = `SUM(cantidad)` del libro de movimientos (vista o columna cacheada actualizada en la misma transacción).

---

## 8. Requisitos no funcionales

- **RNF-01 Responsive:** celulares, tablets y escritorio; app instalable (PWA) deseable.
- **RNF-02 Seguridad:** contraseñas con bcrypt/argon2, CSRF, rate limiting en login y reservas, HTTPS, sesiones seguras.
- **RNF-03 Autorización:** policies por rol y por establecimiento; el aislamiento entre tenants se prueba con tests.
- **RNF-04 Integridad:** FKs, transacciones y restricciones de DB como última línea de defensa.
- **RNF-05 Sobreventa cero:** garantizada por bloqueo + restricciones; probada con tests de concurrencia.
- **RNF-06 Notificaciones:** por cola con reintentos e idempotencia; fallo de email no revierte la reserva.
- **RNF-07 Disponibilidad:** objetivo 99,5 % mensual; despliegue con rollback.
- **RNF-08 Backups:** diarios con retención de 30 días y prueba de restauración periódica.
- **RNF-09 Escalabilidad:** modelo multitenant; paginación en listados; cola desacoplada.
- **RNF-10 Auditoría:** RF-170, inmutable para roles no superadmin.
- **RNF-11 Privacidad:** minimizar datos, consentimientos versionados, exportación y baja a pedido (Ley 25.326 de Argentina).
- **RNF-12 Rendimiento:** agenda semanal y listados ≤ 500 ms p95 con 50.000 reservas; reserva ≤ 1 s p95.
- **RNF-13 Zona horaria:** almacenamiento UTC; presentación en zona del establecimiento; pruebas en cambios de día.
- **RNF-14 Accesibilidad:** WCAG 2.1 AA como objetivo: contraste, foco, etiquetas, no depender solo del color.
- **RNF-15 Calidad:** PHPUnit/Pest; cobertura de servicios del motor ≥ 85 %; CI con tests y análisis estático (Larastan/Pint).
- **RNF-16 Observabilidad:** logs estructurados, alertas ante fallos de colas y scheduler.
- **RNF-17 Idioma:** español (es-AR) con textos en archivos de traducción.

---

## 9. Criterios de aceptación

Formato: *Dado / Cuando / Entonces*.

**Autenticación y alumnos**

- **CA-001 (RF-001, 002):** Dado un email ya registrado, cuando alguien se registra con ese email (con otra capitalización), entonces el sistema rechaza el registro con mensaje claro y no crea usuario.
- **CA-002 (RF-003):** Dado un usuario sin verificar, cuando intenta reservar, entonces se le pide verificar el email.
- **CA-003 (RF-010):** Dado un usuario bloqueado, cuando intenta iniciar sesión, entonces se le deniega el acceso.
- **CA-004 (RN-16):** Dado un alumno con reservas, cuando el admin lo «elimina», entonces queda desactivado y su historial permanece.

**Agenda**

- **CA-010 (RF-041, 042):** Dada una plantilla lunes/miércoles/viernes 18:00 de 8 semanas, cuando corre la generación dos veces, entonces existen exactamente las sesiones esperadas, sin duplicados.
- **CA-011 (RF-043):** Dada una sesión recurrente, cuando el admin la edita eligiendo «solo esta», entonces las demás no cambian; con «esta y futuras», cambian todas las posteriores.
- **CA-012 (RF-034):** Dado un profesor con clase 18:00–19:00, cuando se le asigna otra a las 18:30, entonces el sistema lo impide.
- **CA-013 (RF-047):** Dada una sesión con 5 reservas, cuando se cambia su horario, entonces las 5 reservas se conservan y los alumnos reciben aviso.

**Membresías**

- **CA-020 (RN-02):** Dado un alumno sin plan activo, cuando reserva una actividad que requiere membresía, entonces la reserva se rechaza con `NO_MEMBERSHIP`.
- **CA-021 (RN-03):** Dado un plan vencido ayer, cuando reserva, entonces se bloquea.
- **CA-022 (RN-04):** Dado un plan de 8 clases con 8 usadas, cuando intenta reservar otra, entonces se rechaza.
- **CA-023 (RF-066):** Cuando un admin otorga una excepción manual, entonces la reserva se crea y queda registrado el motivo y el actor.
- **CA-024 (RF-063):** El saldo mostrado siempre coincide con la suma del libro de movimientos.

**Reservas**

- **CA-030 (RN-01, RNF-05):** Dado 1 cupo libre y 20 solicitudes concurrentes, entonces exactamente 1 reserva queda confirmada y las 19 restantes reciben respuesta de clase completa; el conteo nunca supera la capacidad.
- **CA-031 (RN-05):** Dado un alumno ya reservado en una sesión, cuando reserva otra vez, entonces se rechaza como duplicado.
- **CA-032 (RN-06):** Dado un máximo de 2 reservas diarias, cuando intenta la tercera del día, entonces se bloquea.
- **CA-033 (RF-081):** Cuando faltan menos minutos que la anticipación mínima, entonces no se puede reservar.
- **CA-034 (RF-083):** Con aprobación manual activa, la reserva queda `pending` y ocupa cupo hasta ser aceptada o rechazada.

**Cancelación y espera**

- **CA-040 (RN-07):** Dado un plazo de 2 h, cuando cancela con 3 h de anticipación, entonces el cupo se libera y el crédito se devuelve.
- **CA-041 (RN-07):** Cuando cancela con 1 h, entonces se aplica la regla de tardía configurada y se marca `late`.
- **CA-042 (RF-103):** Toda cancelación registra actor, fecha y origen.
- **CA-043 (RF-110):** Dada una clase completa con espera habilitada, cuando se anota, entonces recibe una posición correlativa.
- **CA-044 (RN-09):** Cuando alguien cancela, entonces el primero en espera recibe la oferta con `expires_at`.
- **CA-045 (RF-112):** Si la oferta vence sin respuesta, entonces pasa al siguiente y el anterior queda `expired`.
- **CA-046 (RN-12):** Cuando se cancela una clase con inscriptos y espera, entonces todas las reservas quedan canceladas, se devuelven créditos y se encolan las notificaciones.

**Asistencia y auditoría**

- **CA-050 (RF-120):** Cuando el profesor marca *Presente*, entonces la reserva pasa a `attended` con actor y hora; si la política es «al asistir», se descuenta el crédito.
- **CA-051 (RN-10):** Al cerrar una clase, las reservas confirmadas sin asistencia pasan a `absent`.
- **CA-052 (RF-170):** Dada cualquier modificación crítica, existe un registro con actor, fecha, valores anteriores y nuevos.
- **CA-053 (RNF-03):** Un usuario de un establecimiento nunca puede leer ni modificar datos de otro (prueba automatizada por endpoint).
- **CA-054 (permisos):** Un profesor puede marcar asistencia en sus clases pero recibe 403 al intentar editar precios de planes.

---

## 10. Decisiones confirmadas

Decisiones confirmadas: descuento de crédito **al reservar** con devolución al cancelar a tiempo; reserva previa a vencimiento **se mantiene**; cancelación tardía = **sin devolución**; ofertas de espera = **15 minutos**; umbral de «pocos lugares» = **20 % del cupo o 3 lugares**; aprobación manual **desactivada**; pagos **solo manuales** en MVP.
