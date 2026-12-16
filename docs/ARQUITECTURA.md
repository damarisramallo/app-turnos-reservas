# Documentación de arquitectura y decisiones técnicas

*Sistema de Turnos y Reservas · v0.1 · Noviembre 2026 · Complementa al SRS*

---

## 1. Propósito y formato

Este documento explica **cómo** se construye el sistema y **por qué** se tomaron las decisiones técnicas. El SRS define *qué* hace el producto; aquí se define la arquitectura que lo sostiene.

Las decisiones se registran en formato ADR (Architecture Decision Record): contexto, decisión, alternativas y consecuencias. Cada una tiene un estado: **Aceptada**, **Propuesta** (recomendada, a confirmar) o **Pendiente**.

---

## 2. Factores que condicionan la arquitectura

1. **Corrección bajo concurrencia:** nunca puede haber más reservas que cupos.
2. **Multiestablecimiento:** aislamiento estricto de datos entre gimnasios, con camino a SaaS.
3. **Reglas configurables** por establecimiento sin tocar código.
4. **Trazabilidad:** toda operación crítica es auditable.
5. **Tiempo y zonas horarias:** clases recurrentes, cancelaciones por ventana horaria, cambios de día.
6. **Equipo reducido y desarrollo asistido por IA:** el código debe ser explícito, modular y cubierto por tests para detectar regresiones rápido.
7. **Simplicidad operativa:** pocas piezas móviles en el MVP.

---

## 3. Visión general

### 3.1 Estilo: monolito modular

Una sola aplicación Laravel, organizada en módulos de dominio con dependencias en una dirección. No se usan microservicios: la complejidad operativa no se justifica y las transacciones del motor de reservas necesitan una única base de datos.

### 3.2 Capas

| Capa | Contenido | Regla |
| --- | --- | --- |
| Presentación | Páginas Vue (Inertia), layouts, componentes | Sin reglas de negocio; solo muestra y envía datos |
| HTTP | Controladores, FormRequests, objetos de datos | Controladores finos: validan, autorizan, llaman a una Action |
| Aplicación | **Actions** (`BookClass`, `CancelReservation`, ...) | Un caso de uso por clase; abren la transacción |
| Dominio | Modelos, Enums, Policies, reglas de reserva | Estados y reglas puras, testeables sin HTTP |
| Infraestructura | PostgreSQL, colas, email, almacenamiento | Detrás de interfaces de Laravel (Mail, Queue, Storage) |

Los efectos secundarios (notificaciones, auditoría, promoción de lista de espera) se disparan con **eventos de dominio** tras el commit, no desde dentro de los modelos.

### 3.3 Módulos de dominio

| Módulo | Responsabilidad | Depende de |
| --- | --- | --- |
| Tenancy | Establecimientos, sedes, configuración | — |
| Identity | Usuarios, autenticación, roles, consentimientos | Tenancy |
| Students | Alumnos y su ficha | Identity |
| Scheduling | Actividades, profesores, plantillas, sesiones | Tenancy |
| Membership | Planes, membresías, créditos, pagos | Students |
| Booking | Reservas, cancelación, lista de espera, reglas | Scheduling, Membership |
| Attendance | Asistencia, ausencias, QR (F2) | Booking |
| Penalties | Penalizaciones (F2) | Booking, Membership |
| Notifications | Plantillas, envío, comunicados | todos (por eventos) |
| Audit | Registro de cambios | todos (por eventos) |
| Reporting | Consultas y exportaciones | lectura de todos |

Regla: **Booking** es el único módulo que escribe reservas y créditos de consumo; el resto lo invoca a través de sus Actions.

---

## 4. Registro de decisiones

### ADR-001 · Monolito modular en Laravel

- **Estado:** Aceptada
- **Contexto:** equipo pequeño, transacciones críticas, necesidad de velocidad de desarrollo.
- **Decisión:** una app Laravel con módulos por carpeta/namespace y dependencias dirigidas (ver 3.3).
- **Alternativas:** microservicios (descartado: complejidad); monolito sin módulos (descartado: se vuelve inmanejable).
- **Consecuencias:** despliegue simple; hay que cuidar los límites entre módulos con revisiones y análisis estático.

### ADR-002 · PostgreSQL como base de datos

- **Estado:** Aceptada
- **Contexto:** se necesita integridad fuerte y control de solapamientos.
- **Decisión:** PostgreSQL. Se aprovechan índices únicos parciales, restricciones `EXCLUDE` con rangos de tiempo (`tstzrange` + `btree_gist`), `jsonb` y bloqueos de fila.
- **Alternativas:** MySQL (sin índices parciales ni `EXCLUDE` nativos).
- **Consecuencias:** el hosting debe ofrecer PostgreSQL (ver ADR-016).

### ADR-003 · Multitenancy de base única

- **Estado:** Aceptada
- **Contexto:** futuros gimnasios clientes con datos aislados.
- **Decisión:** una base, columna `establishment_id` en toda tabla de negocio, *global scope* de Eloquent aplicado por un trait, y el establecimiento activo resuelto desde el vínculo activo y revalidado en cada petición. Si el usuario tiene varios vínculos activos en establecimientos distintos, elige con cuál operar. Las sedes son una subdivisión dentro del establecimiento.
- **Alternativas:** base por tenant (más aislamiento, mucho más costo operativo); esquema por tenant.
- **Consecuencias:** hay que garantizar que **ninguna consulta** escape del scope. Se agrega un test automatizado que recorre los endpoints y verifica que un usuario no ve datos de otro establecimiento (CA-053). Los índices compuestos empiezan con `establishment_id` cuando corresponde.

### ADR-004 · Control de concurrencia de cupos

- **Estado:** Aceptada
- **Contexto:** RN-01 y RNF-05 exigen cero sobreventa.
- **Decisión:** la Action `BookClass` corre en transacción, bloquea la fila de `class_sessions` con `SELECT ... FOR UPDATE`, cuenta reservas activas y decide. Además, un índice único parcial `(class_session_id, user_id)` sobre estados activos impide duplicados aunque falle la lógica de aplicación.
- **Alternativas:** contador `available_spots` decrementado atómicamente (riesgo de desincronización); bloqueos distribuidos en Redis (pieza extra innecesaria).
- **Consecuencias:** las reservas de una misma sesión se serializan; es aceptable por el volumen esperado (decenas de personas por clase). Se prueba con tests de concurrencia en procesos paralelos.

### ADR-005 · Agenda: plantillas que generan sesiones materializadas

- **Estado:** Aceptada
- **Contexto:** hay clases recurrentes, pero las reservas, cupos y cancelaciones son por fecha concreta; además hay que editar «solo esta» o «esta y las futuras».
- **Decisión:** `schedule_templates` define la regla; un comando diario genera `class_sessions` en un horizonte móvil (por defecto 8 semanas), de forma idempotente. Editar «solo esta» marca la sesión como excepción; editar «esta y las futuras» actualiza la plantilla y regenera las sesiones futuras sin reservas, o las ajusta preservando las que sí las tienen (RN-13).
- **Alternativas:** calcular ocurrencias al vuelo (complica reservas y consultas); materializar todo un año (datos innecesarios).
- **Consecuencias:** hay una tarea programada crítica (monitoreada) y lógica de reconciliación entre plantilla y sesiones.

### ADR-006 · Créditos como libro de movimientos

- **Estado:** Aceptada
- **Contexto:** descuento al reservar o al asistir, devoluciones, ajustes y auditoría de saldos.
- **Decisión:** `membership_credit_movements` es append-only. El saldo es la suma de movimientos; se puede cachear en la membresía solo si se actualiza en la misma transacción. Correcciones se hacen con movimientos `adjust`, nunca editando.
- **Alternativas:** campo `remaining_classes` editable (pierde trazabilidad).
- **Consecuencias:** consultas de saldo algo más costosas (mitigado con índice por membresía y cache transaccional).

### ADR-007 · Manejo del tiempo

- **Estado:** Aceptada
- **Decisión:** `timestamptz` en UTC; cada establecimiento tiene su zona IANA. La lógica de ventanas (cancelación, anticipación) se calcula en servidor con Carbon. Las plantillas guardan hora **local** del establecimiento y se convierten a UTC al generar sesiones (respeta cambios de horario de verano si la zona los tiene). El frontend recibe ISO 8601 en UTC más la zona del establecimiento.
- **Consecuencias:** tests específicos en cambios de día y de huso horario.

### ADR-008 · Frontend: Inertia 2 + Vue 3 + TypeScript

- **Estado:** Aceptada
- **Contexto:** se quiere TypeScript. Hay dos áreas muy distintas: app del alumno (móvil primero) y panel de administración (denso, escritorio). El stack del backend es Laravel y el desarrollo es asistido por IA.
- **Opciones evaluadas:**

| Opción | Ventajas | Desventajas |
| --- | --- | --- |
| **Inertia + Vue 3 + TS** | Un solo repo y despliegue, sesión y CSRF de Laravel, tipos compartidos, rutas y autorización sin duplicar | Sin API pública gratis |
| Inertia + React + TS | Mismas ventajas; ecosistema grande | Sin ventaja decisiva frente a Vue aquí |
| SPA separada + API (Sanctum) | API lista para app móvil | Doble despliegue, CORS, auth por tokens, duplicación de validaciones |
| Livewire + Alpine | Mínima fricción en PHP | No usa TypeScript; interacciones complejas de agenda más difíciles |

- **Decisión:** **Inertia 2 + Vue 3 (Composition API, `<script setup lang="ts">`) + TypeScript en modo estricto + Tailwind CSS.** Se elige Vue por la experiencia previa con el framework; React con Inertia habría sido igual de válido y la arquitectura no cambia.
- **Detalles:**
  - **Tipos desde el backend:** `spatie/laravel-data` para definir los objetos que viajan al frontend y `spatie/typescript-transformer` para generar los tipos TS automáticamente. Así los estados de reserva, planes y sesiones no se desincronizan entre PHP y TS.
  - **Rutas tipadas:** Laravel Wayfinder (o Ziggy).
  - **Componentes:** shadcn-vue sobre Reka UI, por accesibilidad (RNF-14).
  - **Dos áreas, un build:** `StudentLayout` (móvil primero, barra inferior) y `AdminLayout` (barra lateral), con páginas separadas en `Pages/Student` y `Pages/Admin`.
  - **Estado:** props de Inertia y composables; Pinia solo si surge estado global real del cliente.
  - **Agenda:** grilla propia por columnas de día (como en las referencias); una librería de calendario completa solo si el admin necesita arrastrar y soltar.
  - **Fechas:** `date-fns` con soporte de zonas; nunca formatear sin la zona del establecimiento.
  - **Cupos casi en vivo:** *partial reloads* o polling corto en el detalle de clase; WebSockets (Reverb) fuera del MVP.
  - **PWA:** `vite-plugin-pwa` para instalación y caché del shell; las reservas siempre requieren conexión.
  - **Calidad:** `vue-tsc`, ESLint y Prettier en CI; Vitest para composables; Playwright para el flujo de reservar y cancelar.
- **Consecuencias:** si más adelante hace falta una app móvil nativa, se agrega una capa API (Sanctum) reutilizando las mismas Actions; por eso los controladores se mantienen finos.

### ADR-009 · Autenticación y autorización

- **Estado:** Aceptada
- **Decisión:** autenticación por sesión (cookie) con Fortify o Breeze, verificación de email obligatoria, *rate limiting* en login y reservas. Autorización con `spatie/laravel-permission` usando el establecimiento como *team*, más Policies de Laravel por modelo. Login con Google (Socialite) en F3, vinculando solo por email verificado.
- **Consecuencias:** los permisos por rol son editables por establecimiento; hay que sembrar un conjunto base de permisos y roles por tenant.

### ADR-010 · Colas, tareas programadas y notificaciones

- **Estado:** Aceptada
- **Decisión:** cola en base de datos para el MVP, con migración posible a Redis. Los jobs son idempotentes y se despachan `afterCommit`. Tareas programadas: generar sesiones (diaria), expirar ofertas de lista de espera (cada minuto), cerrar sesiones y marcar ausencias (cada 5 minutos), vencer membresías (diaria), recordatorios y avisos de vencimiento.
- **Consecuencias:** requiere un proceso `queue:work` y un cron del scheduler siempre activos; un fallo de envío no revierte la reserva (RNF-06).

### ADR-011 · Auditoría

- **Estado:** Aceptada
- **Decisión:** `audit_logs` append-only con actor, establecimiento, acción, entidad, valores anteriores y posteriores (jsonb), IP e identificador de petición. Se registra desde las Actions y, para modelos simples, mediante observers.
- **Consecuencias:** las Actions que cambian reservas, membresías, asistencia o agenda deben escribir auditoría en la misma transacción.

### ADR-012 · Borrado lógico y desactivación

- **Estado:** Aceptada
- **Decisión:** `deleted_at` en entidades administrables y estados `inactive` en alumnos, profesores y actividades; claves foráneas con `RESTRICT`. Nunca `CASCADE` sobre datos con historial (RN-16).

### ADR-013 · Estrategia de testing y calidad

- **Estado:** Aceptada
- **Decisión:** Pest. Pirámide: tests unitarios de reglas, tests de *feature* por Action y por endpoint, tests de concurrencia, y pocas pruebas end-to-end con Playwright. Los criterios de aceptación `CA-xxx` del SRS se mapean a tests con el ID en el nombre. CI con tests, Pint, Larastan y `vue-tsc`.
- **Consecuencias:** los tests del motor (concurrencia, créditos, cancelación) se escriben antes que las pantallas.

### ADR-014 · Organización del código

- **Estado:** Aceptada
- **Decisión:** `app/Actions/<Módulo>/`, `app/Models`, `app/Enums`, `app/Policies`, `app/Jobs`, `app/Events` y `app/Data` (objetos para el frontend). Las reglas de reserva se leen desde un servicio `BookingRules` que resuelve configuración del establecimiento, con valores por defecto.
- **Consecuencias:** código predecible, fácil de describir en instrucciones para el asistente de IA.

### ADR-015 · Check-in por QR

- **Estado:** Pendiente (F2)
- **Opciones:** QR personal por reserva escaneado por el staff, o QR fijo por sede escaneado por el alumno. Se decide al iniciar F2; en F1 la asistencia es manual desde la vista de clase.

### ADR-016 · Despliegue e infraestructura

- **Estado:** Aceptada (proveedor por definir)
- **Contexto:** PostgreSQL, workers de cola y scheduler continuo no suelen estar disponibles en hosting compartido tradicional. Además, el objetivo incluye aprender a configurar la infraestructura de punta a punta.
- **Decisión:** VPS propio con Linux (Ubuntu LTS), administrado a mano: Nginx + PHP-FPM, PostgreSQL, Supervisor o systemd para `queue:work`, cron para el scheduler, HTTPS con Let's Encrypt (Certbot), firewall (UFW), acceso SSH solo con llave y sin root, Fail2ban y actualizaciones de seguridad automáticas. Despliegue automatizado con GitHub Actions por SSH: actualizar código, `composer install --no-dev`, compilar el frontend, `migrate --force`, cachear configuración y reiniciar workers. Backups diarios con `pg_dump` a almacenamiento externo, con prueba de restauración periódica (RNF-08). Entornos: local, *staging* y producción.
- **Alternativas:** PaaS (más simple; se descarta a favor del aprendizaje y sigue siendo opción de migración futura); hosting compartido (descartado: sin PostgreSQL ni workers).
- **Consecuencias:** mayor responsabilidad operativa (seguridad, parches, monitoreo, backups). Se mitiga con un checklist de hardening y un *runbook* en `docs/` que permita recrear el servidor desde cero.
- **A definir:** proveedor y plan, dominio y servicio de correo transaccional.

---

## 5. Máquinas de estado

**Reserva:** `pending` → `confirmed` → `attended` | `absent`; `pending`/`confirmed` → `cancelled`; `pending` → `rejected`; `waitlisted` → `confirmed` | `cancelled`. Las transiciones se definen en un único lugar (Enum con método `canTransitionTo`) y toda transición pasa por una Action.

**Sesión:** `scheduled` → `finished` | `cancelled`.

**Membresía:** `pending_payment` → `active` → `suspended` | `expired`; `suspended` → `active`.

**Oferta de lista de espera:** `waiting` → `offered` → `accepted` | `declined` | `expired`; `waiting`/`offered` → `cancelled`.

---

## 6. Seguridad

- Contraseñas con bcrypt o argon2, HTTPS obligatorio, cookies `Secure` y `SameSite`.
- CSRF activo; validación en servidor de toda entrada.
- *Rate limiting* en autenticación, recuperación de contraseña y reservas.
- Autorización por Policy en cada acción; el *scope* de tenant como segunda barrera.
- Datos personales mínimos, consentimientos versionados y baja a pedido (RNF-11).
- Secretos solo en variables de entorno; sin credenciales en el repositorio.
- Dependencias auditadas periódicamente (`composer audit`, `npm audit`).

---

## 7. Observabilidad

- Logs estructurados con identificador de petición y establecimiento.
- Alertas ante fallos de cola, tareas programadas que no corren y errores 5xx.
- Métricas básicas: tiempos de reserva, jobs fallidos, ocupación de cola.
- Seguimiento de errores con un servicio como Sentry.

---

## 8. Riesgos y mitigaciones

| Riesgo | Mitigación |
| --- | --- |
| Fuga de datos entre establecimientos | Global scope, test automático por endpoint, revisión de consultas crudas |
| Sobreventa de cupos | ADR-004, índice único parcial, tests concurrentes |
| Desfase entre plantillas y sesiones | Generación idempotente, tests de edición «solo esta» / «serie», monitoreo del comando |
| Errores de zona horaria | UTC en base, hora local en plantillas, tests en cambios de día |
| Notificaciones duplicadas o perdidas | Jobs idempotentes, `afterCommit`, reintentos |
| Complejidad del modelo para el asistente de IA | Documentación clara, módulos acotados, tareas pequeñas con IDs de requisitos |
| Operación y seguridad del VPS | Checklist de hardening, backups con prueba de restauración y runbook para recrear el servidor |

---

## 9. Decisiones pendientes

1. Proveedor y plan del VPS, dominio y correo transaccional (ADR-016).
2. Proveedor de email y eventual WhatsApp para notificaciones.
3. Método de check-in por QR (ADR-015).
4. Política de retención de logs de auditoría.
5. Licencia y modelo de comercialización.
