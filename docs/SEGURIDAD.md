# Requisitos de seguridad

*Sistema de Turnos y Reservas · v0.1 · Noviembre 2026 · Complementa al SRS y a la documentación de arquitectura*

---

## 1. Propósito y uso

Este documento reúne las condiciones de seguridad que deben cumplirse durante el diseño, la implementación y el despliegue, para que ninguna quede olvidada. Cada requisito tiene un ID (`RS-xxx`) que se puede referenciar en tareas, commits y tests.

**Prioridad:**

- **\[P0\]** Bloqueante: debe estar antes del primer despliegue a producción.
- **\[P1\]** Debe estar antes de operar con datos reales de clientes.
- **\[P2\]** Mejora planificada para fases posteriores.

La sección de datos personales resume obligaciones habituales en Argentina (Ley 25.326), pero no es asesoramiento legal: conviene validarla con un profesional.

---

## 2. Activos y modelo de amenazas

**Activos a proteger:** datos personales de alumnos (incluida la declaración de salud, que es dato sensible), credenciales, saldos de créditos y membresías, integridad de reservas y cupos, datos de cada establecimiento, registros de auditoría y backups.

| Amenaza | Impacto | Requisitos clave |
| --- | --- | --- |
| Acceso a datos de otro establecimiento (IDOR, fallo de scope) | Fuga masiva, pérdida de confianza | RS-040 a RS-045 |
| Toma de cuentas (fuerza bruta, credenciales filtradas, phishing) | Reservas y datos comprometidos | RS-001 a RS-014 |
| Escalada de privilegios (alumno a admin, profesor a admin) | Control total del establecimiento | RS-030 a RS-036 |
| Manipulación de créditos o cupos, abuso del motor de reservas | Pérdida económica, cupos bloqueados | RS-060 a RS-068 |
| Inyección (SQL, XSS, CSV/Excel) | Robo o alteración de datos | RS-050 a RS-056, RS-100 a RS-104, RS-110 a RS-114 |
| Fuga de secretos (`.env`, claves, prompts, repositorio) | Compromiso total | RS-080 a RS-086, RS-160 a RS-165 |
| Compromiso del servidor | Control de datos y servicios | RS-130 a RS-142 |
| Suplantación o reutilización de QR | Asistencia falsa | RS-090 a RS-095 |
| Pérdida de datos o ransomware | Interrupción del negocio | RS-170 a RS-174 |
| Cadena de suministro (paquetes maliciosos) | Código malicioso en producción | RS-150 a RS-156 |

---

## 3. Requisitos

### 3.1 Autenticación

- **RS-001** \[P0\] Contraseñas con hash bcrypt o argon2id (hashing nativo de Laravel); nunca reversibles ni registradas en logs.
- **RS-002** \[P0\] Política de contraseñas: mínimo 10 caracteres, sin reglas de composición forzada, verificación contra contraseñas filtradas (`Password::uncompromised()`).
- **RS-003** \[P0\] Limitación de intentos de login por combinación email + IP, con bloqueo temporal progresivo.
- **RS-004** \[P0\] Mensajes de error genéricos en login y recuperación de contraseña (no revelar si el email existe).
- **RS-005** \[P0\] Verificación de email con URL firmada y con expiración; sin verificar no puede reservar (RF-003).
- **RS-006** \[P0\] Tokens de recuperación de un solo uso, con expiración corta (60 minutos como máximo) e invalidados tras el uso.
- **RS-007** \[P0\] Cambiar contraseña o email exige la contraseña actual y cierra el resto de las sesiones; se notifica por email al titular.
- **RS-008** \[P1\] Doble factor (TOTP) obligatorio para Superadministrador, Administrador y Recepcionista; opcional para Profesor y Alumno.
- **RS-009** \[P1\] Protección anti-bots (por ejemplo Turnstile o reCAPTCHA) en registro y login tras intentos fallidos.
- **RS-010** \[P1\] Registro: limitar altas por IP y evitar enumeración de emails mediante rate limiting.
- **RS-011** \[P2\] Login con Google (F3): vincular solo por email verificado por el proveedor y validar `state` y PKCE.
- **RS-012** \[P1\] Cuentas bloqueadas o desactivadas pierden acceso de inmediato (sesiones activas invalidadas).
- **RS-013** \[P1\] Notificar al usuario ante inicio de sesión desde un dispositivo nuevo (deseable).
- **RS-014** \[P0\] Usuarios creados por administración reciben un enlace para definir su contraseña; nunca se envían contraseñas por email.

### 3.2 Sesiones

- **RS-020** \[P0\] Cookies de sesión con `Secure`, `HttpOnly` y `SameSite=Lax`; HTTPS obligatorio.
- **RS-021** \[P0\] Regenerar el identificador de sesión al iniciar sesión y al cambiar de privilegios; invalidar al cerrar sesión.
- **RS-022** \[P1\] Expiración por inactividad (más corta para roles administrativos) y duración absoluta máxima.
- **RS-023** \[P0\] Protección CSRF activa en toda petición que modifica estado (incluidas las de Inertia).
- **RS-024** \[P1\] Listado de sesiones activas y cierre remoto desde el perfil (deseable).

### 3.3 Autorización

- **RS-030** \[P0\] Denegar por defecto: toda ruta y Action exige autenticación y una Policy o permiso explícito.
- **RS-031** \[P0\] La autorización se aplica en el servidor; ocultar botones en el frontend no cuenta como control.
- **RS-032** \[P0\] Matriz de roles del SRS implementada con `spatie/laravel-permission` y probada por rol (profesor sin acceso a precios ni datos administrativos sensibles).
- **RS-033** \[P0\] Un alumno solo accede a sus propios recursos (reservas, plan, perfil, notificaciones).
- **RS-034** \[P0\] El profesor solo ve y modifica asistencia de sus propias clases.
- **RS-035** \[P0\] Solo Superadministrador asigna o promueve roles de Administrador; ningún rol puede otorgarse a sí mismo permisos superiores.
- **RS-036** \[P1\] Los cambios de rol y permisos se auditan y notifican.
- **RS-037** \[P0\] Protección contra *mass assignment*: `$fillable` explícito en todos los modelos; nunca `$guarded = []`.
- **RS-038** \[P1\] Acciones sensibles (revertir penalización, excepción de plan, ajuste de créditos, exportar alumnos) requieren permiso específico y motivo obligatorio.

### 3.4 Aislamiento entre establecimientos

- **RS-040** \[P0\] Todo modelo de negocio lleva `establishment_id` y el *global scope* se aplica por defecto.
- **RS-041** \[P0\] Route model binding resuelto dentro del scope del establecimiento (evita IDOR: un ID de otro tenant devuelve 404).
- **RS-042** \[P0\] Consultas crudas, `withoutGlobalScopes` y jobs/comandos de consola requieren revisión explícita y pasan el establecimiento de forma obligatoria. Se exceptúan los comandos globales de alta de establecimiento, que aún no tienen establecimiento; la excepción se documenta y se audita.
- **RS-043** \[P0\] Jobs y notificaciones encolados llevan el `establishment_id` y lo restauran al ejecutarse.
- **RS-044** \[P0\] Test automatizado que recorre los endpoints con un usuario de otro establecimiento y verifica que nada se lee ni se modifica.
- **RS-045** \[P1\] Cualquier acción de soporte del Superadministrador sobre un establecimiento (incluida la suplantación) queda auditada y es visible para el cliente.
- **RS-046** \[P0\] Identificadores públicos no secuenciales (UUID) en URLs y respuestas.

### 3.5 Entrada de datos y capa web

- **RS-050** \[P0\] Validación en servidor de toda entrada con FormRequests: tipos, longitudes, rangos y listas permitidas.
- **RS-051** \[P0\] Acceso a datos solo mediante Eloquent o *query builder* con bindings; prohibido concatenar variables en SQL.
- **RS-052** \[P0\] `APP_DEBUG=false` y `APP_ENV=production` en producción; páginas de error sin detalles internos.
- **RS-053** \[P0\] Cabeceras de seguridad: HSTS, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `frame-ancestors` restringido y Content-Security-Policy.
- **RS-054** \[P1\] CSP estricta compatible con Vite e Inertia (con nonce), sin `unsafe-inline` para scripts.
- **RS-055** \[P0\] Hosts y proxies de confianza configurados (`TrustHosts`, `TrustProxies`) para evitar *host header injection* en enlaces de email.
- **RS-056** \[P1\] Límite de tamaño de petición y paginación obligatoria con tope máximo en todos los listados.

### 3.6 Lógica de negocio y abuso

- **RS-060** \[P0\] El motor de reservas aplica bloqueo de fila e índice único parcial (SRS RN-01, ADR-004); es la defensa contra sobreventa y duplicados.
- **RS-061** \[P0\] Los créditos solo se modifican a través de Actions que escriben el libro de movimientos; no hay endpoints que acepten saldos desde el cliente.
- **RS-062** \[P0\] El servidor nunca confía en valores enviados por el cliente para precio, saldo, estado, cupo o rol.
- **RS-063** \[P0\] Rate limiting en reservar, cancelar y anotarse en lista de espera (por usuario e IP).
- **RS-064** \[P1\] Mitigar abuso de cupos: máximo de reservas futuras y diarias (RN-06), penalizaciones por ausencia y detección de patrones de reserva y cancelación repetida.
- **RS-065** \[P0\] Operaciones críticas idempotentes (reintentos o doble clic no duplican reservas, cobros ni movimientos).
- **RS-066** \[P0\] Las transiciones de estado pasan por una única función validada (`canTransitionTo`); ningún estado se cambia directamente.
- **RS-067** \[P1\] Ajustes manuales de créditos y excepciones de plan quedan auditados con actor y motivo; alertar sobre volumen anormal.
- **RS-068** \[P1\] Registro de pagos: no se almacenan datos de tarjeta; si se integra una pasarela, usar tokens y webhooks con firma verificada.

### 3.7 Datos personales y privacidad

- **RS-070** \[P0\] Minimización: solo se piden los datos del SRS; no se recopilan documentos de identidad ni más datos de salud de los necesarios.
- **RS-071** \[P0\] La declaración de salud es dato sensible: consentimiento expreso y versionado, acceso restringido por rol y cifrado a nivel de campo (cast `encrypted`).
- **RS-072** \[P0\] Consentimientos (términos, salud) con versión, fecha e IP (RF-007, RF-008).
- **RS-073** \[P1\] Derechos de los titulares: acceso, rectificación, actualización y supresión. La baja de cuenta anonimiza o desvincula datos personales y conserva el historial operativo (RN-16).
- **RS-074** \[P1\] Política de retención definida para logs, notificaciones, cuentas inactivas y backups.
- **RS-075** \[P0\] Las observaciones internas sobre alumnos nunca se exponen en la app del alumno ni en sus respuestas JSON.
- **RS-076** \[P0\] Las respuestas hacia el frontend usan objetos de datos explícitos (`spatie/laravel-data`), nunca modelos completos, para no filtrar campos como hashes, tokens o notas.
- **RS-077** \[P1\] Evaluar la inscripción de la base de datos ante la autoridad de protección de datos y publicar política de privacidad.
- **RS-078** \[P1\] Definir política para menores de edad: fecha de nacimiento obligatoria y consentimiento de un responsable cuando corresponda.
- **RS-079** \[P1\] Datos de contacto visibles para el staff solo con el permiso correspondiente; los profesores no ven teléfonos ni emails salvo necesidad definida.

### 3.8 Cifrado y secretos

- **RS-080** \[P0\] TLS 1.2 o superior en todo el tráfico externo; redirección de HTTP a HTTPS.
- **RS-081** \[P0\] `.env` fuera del repositorio, con permisos restringidos (600), y `APP_KEY` respaldada en un lugar seguro e independiente.
- **RS-082** \[P0\] Secretos distintos por entorno (local, staging, producción); rotación ante sospecha de exposición.
- **RS-083** \[P0\] Ningún secreto en el código, en variables `VITE_` ni en el frontend compilado.
- **RS-084** \[P1\] Escaneo de secretos en CI (por ejemplo gitleaks) y como pre-commit.
- **RS-085** \[P1\] Backups cifrados antes de salir del servidor.
- **RS-086** \[P1\] Tras rotar `APP_KEY`, plan para re-cifrar los campos `encrypted`.

### 3.9 Check-in por QR

- **RS-090** \[P1\] El QR contiene un token aleatorio de al menos 128 bits (no datos personales ni IDs predecibles).
- **RS-091** \[P1\] El token está asociado a una reserva y una sesión, expira y es de un solo uso (RF-122).
- **RS-092** \[P1\] Solo personal autenticado y autorizado puede escanear; el endpoint valida reserva vigente, ventana horaria y estado.
- **RS-093** \[P1\] Rate limiting en el endpoint de escaneo.
- **RS-094** \[P2\] Si se opta por QR fijo por sede, usar token rotativo de corta vida para evitar capturas reutilizables, y validar ventana horaria.
- **RS-095** \[P1\] Cada check-in registra actor, fecha y hora, y se audita.

### 3.10 Archivos, importación y exportación

- **RS-100** \[P1\] Subidas (foto de perfil): validar tipo real (no solo extensión), tamaño máximo, nombre aleatorio, reprocesar la imagen y quitar metadatos EXIF.
- **RS-101** \[P1\] Archivos de usuario almacenados fuera de `public/` o servidos con URLs firmadas.
- **RS-102** \[P0\] Exportaciones CSV/Excel neutralizan *formula injection*: prefijar con comilla simple los valores que empiecen con `=`, `+`, `-` o `@`.
- **RS-103** \[P1\] Importación CSV (F3): límite de filas y tamaño, validación fila por fila, procesamiento en cola y vista previa antes de confirmar.
- **RS-104** \[P1\] Exportaciones solo para roles autorizados, generadas en cola, con enlace temporal y registro de auditoría.

### 3.11 Frontend (Vue + Inertia + TypeScript)

- **RS-110** \[P0\] Prohibido `v-html` con contenido de usuario; si se necesita texto enriquecido (comunicados), sanitizar en servidor y en cliente.
- **RS-111** \[P0\] Las props de Inertia contienen solo lo que la pantalla necesita; nada sensible se serializa a la página.
- **RS-112** \[P1\] Sin `console.log` de datos personales ni tokens; *source maps* no publicados en producción.
- **RS-113** \[P1\] Enlaces externos con `rel=noopener noreferrer`.
- **RS-114** \[P1\] TypeScript estricto y `vue-tsc` en CI para reducir errores de tipo que deriven en fallos de seguridad.
- **RS-115** \[P1\] El service worker de la PWA no cachea respuestas autenticadas ni datos personales.

### 3.12 Auditoría y registros

- **RS-120** \[P0\] `audit_logs` append-only (SRS sección 16): actor, acción, entidad, antes y después, IP e ID de petición.
- **RS-121** \[P1\] El usuario de base de datos de la aplicación tiene solo `INSERT` y `SELECT` sobre `audit_logs` (sin `UPDATE` ni `DELETE`).
- **RS-122** \[P0\] Registrar eventos de autenticación: login correcto y fallido, bloqueos, recuperación, cambios de contraseña, email y rol.
- **RS-123** \[P0\] Los logs nunca incluyen contraseñas, tokens, cuerpos completos de peticiones ni datos de salud.
- **RS-124** \[P1\] Alertas ante picos de fallos de login, 403/404 anómalos, errores 5xx y fallos de cola o scheduler.
- **RS-125** \[P1\] Logs centralizados o rotados con retención definida y acceso restringido.

### 3.13 Infraestructura (VPS)

- **RS-130** \[P0\] Acceso SSH solo con llave, sin login de root ni por contraseña; usuario de despliegue sin privilegios de administrador.
- **RS-131** \[P0\] Firewall (UFW) con solo los puertos 22, 80 y 443 abiertos; PostgreSQL escucha solo en localhost.
- **RS-132** \[P0\] Fail2ban para SSH y para intentos de login repetidos.
- **RS-133** \[P0\] Actualizaciones de seguridad automáticas del sistema operativo y política de reinicios.
- **RS-134** \[P0\] Nginx expone solo `public/`; bloquear archivos ocultos (`.env`, `.git`), ocultar versión del servidor.
- **RS-135** \[P0\] PHP-FPM con usuario dedicado, `expose_php=Off`, `display_errors=Off` y permisos mínimos en `storage/` y `bootstrap/cache`.
- **RS-136** \[P0\] Certificados Let's Encrypt con renovación automática y monitoreo de vencimiento.
- **RS-137** \[P1\] Workers de cola y scheduler bajo Supervisor o systemd con usuario sin privilegios y reinicio automático.
- **RS-138** \[P1\] Monitoreo básico de disco, memoria, CPU y disponibilidad externa.
- **RS-139** \[P1\] Límites de conexión y de tasa en Nginx como primera defensa ante abuso y denegación de servicio.
- **RS-140** \[P1\] Checklist de hardening y *runbook* en `docs/` que permita recrear el servidor desde cero.
- **RS-141** \[P1\] Entornos separados: staging no usa datos reales de producción (o se anonimizan).
- **RS-142** \[P1\] Correo transaccional con SPF, DKIM y DMARC configurados para el dominio.

### 3.14 Base de datos

- **RS-145** \[P0\] Rol de base de datos de la aplicación con privilegios mínimos (sin superusuario, sin `CREATE ROLE`); migraciones con un rol separado.
- **RS-146** \[P0\] Contraseñas de base de datos largas y únicas, solo en `.env`.
- **RS-147** \[P1\] Restricciones de integridad como segunda barrera: FKs `RESTRICT`, índices únicos parciales, `CHECK` y `EXCLUDE`.
- **RS-148** \[P1\] Si la base se separa del servidor web, conexión con SSL.

### 3.15 CI/CD y dependencias

- **RS-150** \[P0\] Rama `main` protegida: revisión obligatoria y CI verde antes de integrar.
- **RS-151** \[P0\] Secretos de despliegue en GitHub Actions Secrets, con llave SSH dedicada y de alcance limitado.
- **RS-152** \[P1\] `composer audit` y `npm audit` en CI; Dependabot o Renovate para actualizaciones.
- **RS-153** \[P1\] Lockfiles versionados; instalaciones reproducibles (`composer install`, `npm ci`).
- **RS-154** \[P1\] Acciones de GitHub fijadas por versión o hash, sin ejecutar código de terceros no revisado.
- **RS-155** \[P1\] Antes de instalar un paquete nuevo, verificar que existe, es mantenido y es el que se busca (riesgo de paquetes falsos con nombres parecidos).
- **RS-156** \[P1\] Análisis estático (Larastan) con reglas de seguridad y revisión de dependencias nuevas.

### 3.16 Desarrollo asistido por IA (OpenCode)

- **RS-160** \[P0\] No incluir `.env`, claves, tokens ni datos reales de producción en prompts, contexto ni archivos de instrucciones.
- **RS-161** \[P0\] El agente trabaja con datos de prueba y sin acceso a producción ni a credenciales de despliegue.
- **RS-162** \[P1\] Configurar permisos del agente: confirmación manual para comandos destructivos, instalación de paquetes y acceso a red.
- **RS-163** \[P0\] Todo código generado se revisa antes de integrarlo, con atención especial a autenticación, autorización, consultas SQL, scopes de tenant y manejo de secretos.
- **RS-164** \[P0\] Las reglas de seguridad críticas se cubren con tests propios (no solo los que genere el agente) y se ejecutan en CI.
- **RS-165** \[P1\] Incluir un resumen de estos requisitos en el archivo de instrucciones del repositorio para que el agente los respete.

### 3.17 Backups y continuidad

- **RS-170** \[P0\] Backups diarios de PostgreSQL con retención de 30 días, cifrados y guardados fuera del servidor.
- **RS-171** \[P0\] Prueba de restauración periódica documentada (un backup no probado no cuenta).
- **RS-172** \[P1\] Acceso a backups restringido y registrado; credenciales distintas a las de la aplicación.
- **RS-173** \[P1\] Objetivos definidos: RPO de 24 horas como máximo y RTO acordado.
- **RS-174** \[P2\] Copia de archivos subidos y de la configuración del servidor.

### 3.18 Respuesta a incidentes

- **RS-180** \[P1\] Procedimiento escrito: detectar, contener, rotar secretos, restaurar, comunicar y documentar lo aprendido.
- **RS-181** \[P1\] Contacto y responsable definidos; plantilla de aviso a los establecimientos afectados.
- **RS-182** \[P1\] Capacidad de revocar sesiones y tokens de todos los usuarios ante una sospecha de compromiso.
- **RS-183** \[P1\] Revisar obligaciones de notificación ante incidentes con datos personales.

---

## 4. Criterios de aceptación de seguridad

Formato: *Dado / Cuando / Entonces*. Cada uno debe tener un test automatizado o una verificación manual documentada.

- **CA-S01 (RS-003):** tras 5 intentos fallidos de login con el mismo email e IP, el sexto es rechazado con bloqueo temporal.
- **CA-S02 (RS-004):** recuperar contraseña con un email inexistente devuelve la misma respuesta que con uno existente.
- **CA-S03 (RS-006):** un token de recuperación usado o vencido es rechazado.
- **CA-S04 (RS-021):** el ID de sesión cambia tras iniciar sesión.
- **CA-S05 (RS-023):** una petición POST sin token CSRF válido responde 419.
- **CA-S06 (RS-033, RS-041):** un alumno que pide la reserva de otro alumno recibe 404; si el establecimiento propio está desactivado, recibe 403.
- **CA-S07 (RS-034):** un profesor que marca asistencia en una clase ajena recibe 403.
- **CA-S08 (RS-032):** un profesor que intenta editar el precio de un plan recibe 403.
- **CA-S09 (RS-035):** un administrador no puede asignarse el rol de Superadministrador.
- **CA-S10 (RS-044):** ningún endpoint devuelve ni modifica datos de otro establecimiento.
- **CA-S11 (RS-037):** enviar campos no permitidos (por ejemplo `role`, `establishment_id`) en una petición no los modifica.
- **CA-S12 (RS-062):** enviar un saldo o un estado desde el cliente no altera los valores del servidor.
- **CA-S13 (RS-063):** superar el límite de reservas por minuto responde 429.
- **CA-S14 (RS-065):** repetir la misma petición de reserva no crea una segunda reserva ni un segundo consumo de crédito.
- **CA-S15 (RS-075, RS-076):** la respuesta al alumno nunca contiene observaciones internas ni campos ocultos.
- **CA-S16 (RS-071):** el campo de declaración de salud está cifrado en la base de datos.
- **CA-S17 (RS-091):** un QR usado dos veces o fuera de ventana horaria es rechazado.
- **CA-S18 (RS-102):** una celda que empieza con `=` sale neutralizada en la exportación.
- **CA-S19 (RS-110):** un comunicado con `<script>` se muestra como texto inofensivo, sin ejecutarse.
- **CA-S20 (RS-053):** las respuestas incluyen las cabeceras de seguridad definidas.
- **CA-S21 (RS-121):** la aplicación no puede modificar ni borrar registros de `audit_logs`.
- **CA-S22 (RS-123):** una prueba de login fallido no deja contraseñas en los logs.
- **CA-S23 (RS-131):** un escaneo externo de puertos solo detecta 22, 80 y 443.
- **CA-S24 (RS-171):** un backup se restaura en un entorno limpio y la aplicación funciona.

---

## 5. Checklist previo a producción

**Aplicación**

- [ ] Todos los requisitos \[P0\] cumplidos y con su prueba asociada.
- [ ] `APP_DEBUG=false`, claves generadas y secretos distintos de los de desarrollo.
- [ ] Test de aislamiento entre establecimientos en verde.
- [ ] Política de privacidad, términos y consentimientos publicados.

**Servidor**

- [ ] SSH con llave, sin root, firewall activo, Fail2ban y actualizaciones automáticas.
- [ ] HTTPS con renovación automática; HSTS activado.
- [ ] PostgreSQL solo en localhost, con rol de mínimo privilegio.
- [ ] Workers y scheduler corriendo bajo supervisión.

**Operación**

- [ ] Backups diarios cifrados y restauración probada.
- [ ] Alertas de errores, colas y disponibilidad configuradas.
- [ ] Procedimiento de incidentes y responsables definidos.
- [ ] SPF, DKIM y DMARC verificados.

**Verificación**

- [ ] `composer audit` y `npm audit` sin vulnerabilidades críticas.
- [ ] Escaneo de secretos sin hallazgos.
- [ ] Escaneo dinámico básico (por ejemplo OWASP ZAP baseline) sobre staging.
- [ ] Revisión manual de autenticación, autorización y consultas sensibles.

---

## 6. Decisiones pendientes

1. Política para menores de edad y consentimiento de responsables (RS-078).
2. Obligaciones de registro de la base de datos y política de privacidad con asesoramiento legal (RS-077).
3. Proveedor de correo transaccional y de anti-bots.
4. Retención de logs, notificaciones y backups (RS-074, RS-170).
5. Si habrá pasarela de pagos en el futuro y su impacto en el alcance de seguridad (RS-068).
