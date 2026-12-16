# Registro de decisiones del proyecto

*Sistema de Turnos y Reservas · v1.0 · 17 de noviembre de 2026*

---

## 1. Propósito

Reunir en un solo lugar las decisiones **confirmadas** hasta hoy, resolver las contradicciones detectadas entre documentos y listar qué debe cambiar en cada uno. Mientras no se actualicen el SRS, la arquitectura y los requisitos de seguridad, **este documento prevalece** ante cualquier diferencia.

---

## 2. Resumen de decisiones

### 2.1 Producto y negocio

| ID | Tema | Decisión | Fase |
| --- | --- | --- | --- |
| D-01 | Confirmación de reservas | En F1 toda reserva válida pasa directo a `confirmed`. El estado `pending` queda definido en el enum y en las reglas de cupo; la bandera `auto_confirm` solo admite `true`. La aprobación manual pasa a F2. | F1 / F2 |
| D-02 | Descuento de créditos | En F1 solo se descuenta **al reservar**, con devolución si se cancela a tiempo. La opción «al asistir» y su configuración pasan a F2. | F1 / F2 |
| D-03 | Solapamiento de profesores | **No se permite**, sin excepciones. Restricción `EXCLUDE` incondicional en PostgreSQL. | F1 |
| D-04 | Menores de edad | El registro propio es solo para mayores de 18 (validado con la fecha de nacimiento). Los menores se dan de alta desde administración, con datos del responsable y su consentimiento registrado. | F1 |
| D-05 | Notificaciones | Email e in-app. Push web vía PWA en F2. WhatsApp fuera de F1 y F2; se evalúa en F3. | F1 a F3 |
| D-06 | Check-in por QR | QR fijo por sede con token rotativo (\~60 s), sin geolocalización y con respaldo manual. | F2 |
| D-07 | Licencia y comercialización | Repositorio privado con licencia propietaria. SaaS por suscripción por establecimiento; precios en F3. | F3 |
| D-08 | Valores por defecto del SRS | Se mantienen los de la sección 10 del SRS: reserva previa a un vencimiento sigue válida; cancelación tardía sin devolución; oferta de lista de espera de 15 minutos; «pocos lugares» = 20 % del cupo o 3 lugares; pagos solo manuales. | F1 |

### 2.2 Técnicas

| ID | Tema | Decisión |
| --- | --- | --- |
| D-10 | Frontend | Inertia 2 + Vue 3 + TypeScript estricto + Tailwind (ADR-008, aceptada). |
| D-11 | Autenticación | **Starter kit oficial de Laravel para Vue con Inertia** (Fortify), con 2FA incluido. Breeze queda descartado. |
| D-12 | Hosting | VPS en **AWS Lightsail**, administrado a mano (ADR-016). |
| D-13 | Correo transaccional | **Amazon SES** desde el inicio. |
| D-14 | Anti-bots | **Cloudflare Turnstile** en registro y login. |
| D-15 | Doble factor (TOTP) | Obligatorio para Superadministrador, Administrador y Recepcionista; opcional para Profesor y Alumno. Debe estar activo antes del primer cliente real. |
| D-16 | Retención de datos | Ver sección 3.4. |
| D-17 | Rate limiting | Ver sección 3.5. |
| D-18 | Permisos iniciales | Ver sección 3.6. |
| D-19 | Privacidad y registro de la base | **Diferido**: política de privacidad y registro de la base de datos se definen con el desarrollo avanzado y asesoramiento legal. |

### 2.3 Tenancy y acceso

| ID | Tema | Decisión | Fase |
| --- | --- | --- | --- |
| D-20 | Sin vínculo activo | Un usuario autenticado sin vínculo activo ve “Tu cuenta no está asignada a ningún establecimiento” y solo puede cerrar sesión. | F1 |
| D-21 | Varios vínculos activos | Un usuario puede tener varios vínculos activos en establecimientos distintos. Elige con cuál operar; no se bloquea la cuenta. La selección se revalida en cada petición. | F1 |
| D-22 | Operador del sistema | Excepción global sin vínculo ni establecimiento activo. En F1 opera por consola con SSH; 2FA web según la spec 004. | F1 |
| D-23 | Pertenencia y estado | Primero se comprueba la pertenencia: recurso ajeno → 404. Luego el estado o permiso: establecimiento desactivado o permiso faltante → 403. | F1 |
| D-24 | Operador sobre establecimiento desactivado | Solo lectura, reactivación y gestión de vínculos; no otras operaciones. | F1 |
| D-25 | Ciclo de vida de vínculos | Varios activos en establecimientos distintos; máximo uno por par. Alta y reactivación exigen usuario habilitado y establecimiento activo. Desactivar o reactivar no borra historial. | F1 |
| D-26 | Ciclo de vida de establecimientos | Desactivar o reactivar no modifica vínculos ni borra datos. Los usuarios pierden o recuperan acceso desde la petición siguiente. | F1 |
| D-27 | No-op de estados | Repetir desactivar o reactivar no cambia el estado, no actualiza `updated_at` ni genera una transición nueva; informa con código 0. | F1 |
| D-28 | Sedes | El alta de establecimiento crea una sede principal activa con dirección obligatoria y nombre opcional (`Sede principal` por defecto). Un establecimiento tiene una o más sedes; el nombre es único por establecimiento. Desactivar o reactivar conserva datos. No existe `is_main` y no se crea otra sede automáticamente. | F1 |
| D-29 | Consentimientos | Los consentimientos de plataforma son globales; los específicos del gimnasio pertenecen al establecimiento. `user_consents` se diferencia por alcance. El detalle se define en la spec 003. | F1 |

---

## 3. Detalle de las decisiones

### 3.1 Autenticación con el kit oficial (D-11)

El kit oficial usa Fortify como backend sin vistas propias y entrega páginas Inertia, por lo que la integración es nativa. Para evitar sorpresas:

1. Instalar el kit con el stack Vue y verificar, en la versión instalada, que incluye Fortify y la autenticación de dos factores.
2. Personalizar el registro: nombre, apellido, teléfono, fecha de nacimiento, bloqueo de menores de 18, aceptación de términos y consentimientos versionados, y Turnstile.
3. Revisar las respuestas de login y registro; personalizar `LoginResponse` y `RegisterResponse` solo si hace falta.
4. Agregar límites de intentos propios (sección 3.5) y sesiones con las reglas del documento de seguridad.
5. **Exigir 2FA por rol:** middleware que, para los roles obligatorios, redirige a la configuración de 2FA hasta que esté activa y lo solicita en cada inicio de sesión.
6. Test end-to-end del flujo de registro, login, verificación de email, recuperación de contraseña y 2FA, ejecutado en CI.

### 3.2 Solapamiento de profesores (D-03)

- Restricción `EXCLUDE USING gist (instructor_id WITH =, tstzrange(starts_at, ends_at) WITH &&)` filtrada para ignorar sesiones canceladas o borradas.
- Se elimina la cláusula «salvo permiso explícito» de RF-034 y RN-15 y no existe el permiso `allow_instructor_overlap`.
- Al crear o editar una sesión, la validación de aplicación da un mensaje claro; la restricción de base de datos es la última defensa.
- El generador de sesiones omite la que choca, continúa con las demás e informa el conflicto al administrador.
- Al mover o editar una sesión con reservas, se aplica la misma restricción y se rechaza el cambio si genera un choque.

### 3.3 Check-in por QR (D-06, F2)

- Cada sede muestra en una pantalla de recepción un QR con un token que cambia cada \~60 segundos.
- El alumno lo escanea desde su celular; el sistema valida que esté autenticado, tenga una reserva vigente en la sede y dentro de la ventana horaria de la clase, y que el token sea el actual o el inmediato anterior (tolerancia por desfase de reloj o de lectura).
- Un check-in por reserva; se registra fecha, hora y origen.
- Sin geolocalización. Respaldo manual desde la vista de clase (marcar Presente).
- A validar en F2: cómo se autentica la pantalla de recepción (sesión de staff en modo pantalla) y límites de escaneo.

### 3.4 Retención de datos (D-16)

| Dato | Retención |
| --- | --- |
| `audit_logs` | 2 años en línea; luego archivo hasta completar 5 años |
| Notificaciones | 12 meses |
| Cuentas inactivas | Aviso y anonimización tras 24 meses sin actividad |
| Backups | 30 diarios y 3 mensuales |
| Pagos y membresías | 10 años (validar con un contador) |

Notas: el archivado de `audit_logs` lo ejecuta un rol de base de datos distinto al de la aplicación, porque ese último solo tiene `INSERT` y `SELECT` (RS-121). La anonimización conserva el historial operativo sin datos personales (RN-16).

### 3.5 Límites de frecuencia (D-17)

En un gimnasio muchos alumnos comparten la IP del wifi: los límites por IP son generosos y los de reservas van por usuario.

| Acción | Límite |
| --- | --- |
| Login | 5 intentos/min por email + IP; 30/min por IP |
| Recuperar contraseña | 3/hora por email; 10/hora por IP |
| Registro | 10/hora por IP |
| Reservar, cancelar, lista de espera | 10/min por usuario |
| Escaneo de QR | 60/min por usuario del staff |
| Exportaciones | 5/hora por usuario |
| General | 120/min por usuario autenticado |

### 3.6 Permisos iniciales del seeder (D-18)

Formato `módulo.acción`, con el establecimiento como *team* de `spatie/laravel-permission`.

- **students:** view, create, update, suspend, view\_internal\_notes, export, import
- **schedule:** view, manage\_activities, manage\_venues, manage\_instructors, manage\_sessions, cancel\_session
- **plans:** view, manage\_plans, assign\_membership, register\_payment, adjust\_credits, grant\_exception
- **bookings:** view\_all, book\_for\_student, cancel\_for\_student, move, view\_waitlist, export; approve *(F2)*
- **attendance:** mark, mark\_own\_classes, revert
- **penalties** *(F2)*: apply, revert
- **settings:** manage\_rules, manage\_roles
- **reports:** view\_basic, view\_all, export
- **communications** *(F2)*: manage, send
- **audit:** view

**Roles:**

- **Superadministrador:** todo, con acceso global fuera de los equipos (`Gate::before`).
- **Administrador:** todo menos la gestión de establecimientos.
- **Recepcionista:** alumnos (ver, crear, editar), reservas, asistencia, asignar planes, registrar pagos y reportes básicos.
- **Profesor:** ver agenda y `attendance.mark_own_classes`.
- **Alumno:** sin permisos de Spatie; se rige por políticas de propiedad.

---

## 4. Tareas derivadas de las decisiones

**Amazon SES (D-13)**

- Verificar el dominio y configurar DKIM, SPF y DMARC.
- Solicitar la salida del *sandbox*, que solo permite enviar a direcciones verificadas.
- Configurar el manejo de rebotes y quejas (por ejemplo, SNS hacia una ruta de la aplicación) y suprimir direcciones inválidas.
- Usar el driver de SES de Laravel y credenciales IAM con permisos mínimos solo para enviar.

**AWS Lightsail (D-12)**

- Elegir región y plan (referencia: 2 vCPU y 2 a 4 GB de RAM) verificando disponibilidad y precios vigentes.
- Asignar IP estática y configurar el firewall de Lightsail en coherencia con UFW (puertos 22, 80 y 443).
- Activar *snapshots* automáticos, además de los `pg_dump` cifrados fuera del servidor.
- Redactar el *runbook* de creación del servidor (RS-140).

**Cloudflare Turnstile (D-14)**

- Crear las claves por entorno, verificar el token en el servidor en registro y login (tras intentos fallidos) y definir qué pasa si el servicio no responde.

**Autenticación (D-11, D-15)**

- Implementar el middleware que exige 2FA por rol y la pantalla de configuración con códigos de recuperación.
- Definir el proceso de recuperación de acceso si un administrador pierde su dispositivo.

---

## 5. Cambios a aplicar en los otros documentos

| Documento | Sección o ID | Cambio |
| --- | --- | --- |
| SRS | RF-083, CA-034, flujo 6.1 | Aprobación manual pasa a F2; en F1 las reservas válidas pasan a `confirmed` |
| SRS | RF-064, RN-11 | F1: solo «al reservar»; configurable en F2 |
| SRS | RF-034, RN-15, CA-012 | Quitar «salvo permiso explícito»; solapamiento prohibido |
| SRS | RF-001, RF-020 | Registro propio solo para mayores de 18; alta de menores por administración con responsable |
| SRS | RF-150, sección 6.4 | Notificaciones por email e in-app; push web PWA en F2; QR rotativo por sede |
| SRS | Sección 10 | Renombrar a «Decisiones confirmadas» y remitir a este registro |
| SRS | Sección 2 | Separar gestión de establecimientos y de sedes; alinear con D-18 |
| SRS | 7.1 y RF-031 | Sede principal automática, dirección obligatoria, nombre único por establecimiento y alcance de consentimientos |
| SRS | 7.3 | Registrar unicidad de nombre de sede por establecimiento y de par usuario-establecimiento |
| Arquitectura | ADR-003 | Establecimiento de la petición revalidado en cada petición y selector cuando hay varios vínculos activos |
| Arquitectura | ADR-009 | Autenticación con el kit oficial (Fortify); 2FA por rol |
| Arquitectura | ADR-015 | Pasa a **Aceptada**: QR rotativo por sede |
| Arquitectura | ADR-016 | Proveedor AWS Lightsail; correo con Amazon SES |
| Arquitectura | Sección 9 | Actualizar pendientes |
| Seguridad | RS-008 | 2FA obligatorio para Superadmin, Admin y Recepcionista, antes del primer cliente real |
| Seguridad | RS-009 | Anti-bots: Cloudflare Turnstile |
| Seguridad | RS-074, RS-170 | Valores de retención de la sección 3.4 |
| Seguridad | RS-078 | Política de menores definida en D-04 |
| Seguridad | RS-090 a RS-094 | Ajustar a QR fijo con token rotativo |
| Seguridad | RS-063 y límites | Incorporar la tabla de la sección 3.5 |
| Seguridad | Sección 6 | Actualizar pendientes |
| README | Stack y decisiones abiertas | Frontend, hosting, correo y autenticación resueltos |

---

## 6. Pendientes

1. **Política de privacidad y registro de la base de datos** ante la autoridad de protección de datos (D-19), con asesoramiento legal.
2. **Retención de pagos y membresías:** validar los 10 años con un contador.
3. **Plan y región de Lightsail:** definir con precios y disponibilidad vigentes.
4. **Precios y planes comerciales del SaaS** (F3).
5. **Autenticación de la pantalla de recepción** para el QR rotativo (F2).
6. **Recuperación de acceso con 2FA** para el personal que pierda su dispositivo.
