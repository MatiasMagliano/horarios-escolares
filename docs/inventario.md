# Inventario técnico del 11/12/2026

[Volver al relevamiento](relevamiento.md) · Revisión `fc8a531`. Generado desde Laravel, el catálogo del código y los metadatos de MariaDB. No incluye registros de usuarios ni datos escolares.

Actualización posterior a la revisión inicial · [Etapa 1.2](diseno-permutas.md#etapa-12--formulario-y-frizado-implementados). La migración agrega `datos_institucionales.grilla_frizada`, `cambio_horario_detalles.cm_docente_id` y `cambios_horario.firmas_verificadas_en`.

## Rutas propias

Se omiten HEAD implícito y el grupo web común. Las verificaciones internas de cada acción se suman a las de la ruta.

| Método | URI | Nombre | Middleware declarado |
|---|---|---|---|
| GET | `/instituciones/seleccionar` | instituciones.select | auth |
| POST | `/instituciones/seleccionar` | instituciones.store | auth |
| GET | `/admin/instituciones` | admin.instituciones | auth, super-admin |
| GET | `/admin/materias` | admin.materias | auth, super-admin |
| GET | `/admin/usuarios` | admin.usuarios | auth, super-admin |
| GET | `/admin/permisos` | admin.permisos | auth, super-admin |
| GET | `/admin/permisos/presets` | admin.permisos.presets | auth, super-admin |
| GET | `/` | — | auth, institucion.activa |
| GET | `/dashboard` | dashboard | auth, institucion.activa, can:dashboard.view |
| GET | `/admin/horarios` | admin.horarios | auth, institucion.activa, can:schedules.view |
| GET | `/admin/cursos` | admin.cursos | auth, institucion.activa, can:courses.view |
| GET | `/admin/cursos/listado` | admin.cursos.listado | auth, institucion.activa, can:courses.view |
| GET | `/admin/cursos/materias` | admin.cursos.materias | auth, institucion.activa, can:course_subjects.view |
| GET | `/admin/docentes` | admin.docentes | auth, institucion.activa, can:teachers.view |
| GET | `/admin/espacios` | admin.espacios | auth, institucion.activa, can:spaces.utilization |
| GET | `/admin/espacios/utilizacion` | admin.espacios.utilizacion | auth, institucion.activa, can:spaces.utilization |
| GET | `/admin/espacios/administracion` | admin.espacios.administracion | auth, institucion.activa, can:spaces.view |
| GET | `/admin/cambios-horario` | admin.cambios-horario | auth, institucion.activa, can:schedule_changes.view |
| GET | `/admin/alertas/superposiciones-docentes` | admin.alertas.superposiciones-docentes | auth, institucion.activa, can:alerts.superpositions |
| GET | `/pdf/horario-curso/{curso}` | pdf.horario-curso | auth, institucion.activa, can:schedules.export_pdf |
| GET | `/pdf/utilizacion-espacios/{espacio}` | pdf.utilizacion-espacios | auth, institucion.activa, can:spaces.utilization |
| GET | `/pdf/cambio-horario/{cambio}/acta` | pdf.cambio-horario-acta | auth, institucion.activa, can:schedule_changes.sign |
| GET | `/pdf/cambio-horario/{cambio}/acta-firmada` | pdf.cambio-horario-acta-firmada | auth, institucion.activa, can:schedule_changes.view |
| GET | `/profile` | profile.edit | auth, institucion.activa |
| PATCH | `/profile` | profile.update | auth, institucion.activa |
| DELETE | `/profile` | profile.destroy | auth, institucion.activa |
| GET | `/login` | login | guest |
| POST | `/login` | — | guest |
| GET | `/forgot-password` | password.request | guest |
| POST | `/forgot-password` | password.email | guest |
| GET | `/reset-password/{token}` | password.reset | guest |
| POST | `/reset-password` | password.store | guest |
| GET | `/verify-email` | verification.notice | auth |
| GET | `/verify-email/{id}/{hash}` | verification.verify | auth, signed, throttle:6,1 |
| POST | `/email/verification-notification` | verification.send | auth, throttle:6,1 |
| GET | `/confirm-password` | password.confirm | auth |
| POST | `/confirm-password` | — | auth |
| PUT | `/password` | password.update | auth |
| POST | `/logout` | logout | auth |

## Permisos predeterminados

Según `PermissionCatalog::rolePermissions()`. Los presets y la configuración institucional pueden cambiar estos valores. El superadministrador se resuelve por separado.

| Permiso | Administrador | Preceptor | Aprobador | Secretario |
|---|---|---|---|---|
| `schedules.view` | Sí | Sí | Sí | Sí |
| `schedules.create` | Sí | — | — | — |
| `schedules.update` | Sí | — | — | — |
| `schedules.delete` | Sí | — | — | — |
| `schedules.export_pdf` | Sí | Sí | Sí | Sí |
| `time_blocks.view` | Sí | Sí | Sí | Sí |
| `time_blocks.create` | Sí | — | — | — |
| `time_blocks.update` | Sí | — | — | — |
| `time_blocks.delete` | Sí | — | — | — |
| `courses.view` | Sí | Sí | Sí | Sí |
| `courses.create` | Sí | — | — | — |
| `courses.update` | Sí | — | — | — |
| `courses.delete` | Sí | — | — | — |
| `course_subjects.view` | Sí | Sí | Sí | Sí |
| `course_subjects.create` | Sí | — | — | — |
| `course_subjects.update` | Sí | — | — | — |
| `course_subjects.delete` | Sí | — | — | — |
| `teachers.view` | Sí | Sí | Sí | Sí |
| `teachers.create` | Sí | — | Sí | Sí |
| `teachers.update` | Sí | — | Sí | Sí |
| `teachers.delete` | Sí | — | Sí | Sí |
| `teachers.activate` | Sí | — | Sí | — |
| `subjects.view` | Sí | Sí | Sí | Sí |
| `subjects.create` | Sí | — | — | Sí |
| `subjects.update` | Sí | — | — | Sí |
| `subjects.delete` | Sí | — | — | Sí |
| `spaces.view` | Sí | Sí | Sí | Sí |
| `spaces.create` | Sí | — | — | — |
| `spaces.update` | Sí | — | — | — |
| `spaces.delete` | Sí | — | — | — |
| `spaces.utilization` | Sí | Sí | Sí | Sí |
| `schedule_changes.view` | Sí | Sí | Sí | Sí |
| `schedule_changes.create` | Sí | — | Sí | Sí |
| `schedule_changes.update` | Sí | — | Sí | Sí |
| `schedule_changes.delete` | Sí | — | Sí | Sí |
| `schedule_changes.approve` | Sí | — | Sí | — |
| `schedule_changes.manage` | Sí | — | Sí | — |
| `schedule_changes.effective` | Sí | — | Sí | — |
| `schedule_changes.sign` | Sí | — | — | Sí |
| `institutions.view` | Sí | — | — | — |
| `institutions.create` | Sí | — | — | — |
| `institutions.update` | Sí | — | — | — |
| `institutions.delete` | Sí | — | — | — |
| `users.view` | Sí | — | — | — |
| `users.create` | Sí | — | — | — |
| `users.update` | Sí | — | — | — |
| `users.delete` | Sí | — | — | — |
| `roles.view` | Sí | — | — | — |
| `roles.create` | Sí | — | — | — |
| `roles.update` | Sí | — | — | — |
| `roles.delete` | Sí | — | — | — |
| `permissions.view` | Sí | — | — | — |
| `permissions.create` | Sí | — | — | — |
| `permissions.update` | Sí | — | — | — |
| `permissions.delete` | Sí | — | — | — |
| `dashboard.view` | Sí | Sí | Sí | Sí |
| `reports.generate` | Sí | Sí | Sí | Sí |
| `alerts.superpositions` | Sí | Sí | Sí | Sí |

## Esquema físico de MariaDB

Claves foráneas declaradas y acción de borrado del registro padre. Los índices únicos incluyen la clave primaria. Las relaciones polimórficas pueden carecer de clave foránea.

### `bloques_horarios`

id, institucion_id, nombre, turno, orden, hora_inicio, hora_fin, duracion_minutos, tipo, es_editable, created_at, updated_at.

- Única (institucion_id, turno, orden)
- PK (id)
- institucion_id → datos_institucionales (id) · cascade

### `bloque_horario_configs`

id, institucion_id, nombre, turno, orden, hora_inicio, hora_fin, tipo, created_at, updated_at.

- PK (id)
- institucion_id → datos_institucionales (id) · cascade

### `cache`

key, value, expiration.

- PK (key)

### `cache_locks`

key, owner, expiration.

- PK (key)

### `cambios_horario`

id, institucion_id, numero_acta, anio_acta, duracion, tipo_cambio, docente_id, curso_id, materia_id, ciclo_lectivo, fecha_desde, fecha_hasta, acta, path_acta, estado, autorizado_por, autorizado_en, firmado_por, firmado_en, activado_por, activado_en, finalizado_por, finalizado_en, anulado_por, anulado_en, pedido_por, pedido_en, created_at, updated_at.

- Única (institucion_id, anio_acta, numero_acta)
- PK (id)
- activado_por → users (id) · restrict
- anulado_por → users (id) · set null
- autorizado_por → users (id) · restrict
- curso_id → cursos (id) · restrict
- docente_id → docentes (id) · restrict
- finalizado_por → users (id) · restrict
- firmado_por → users (id) · restrict
- institucion_id → datos_institucionales (id) · cascade
- materia_id → materias (id) · restrict
- pedido_por → users (id) · restrict

### `cambio_horario_detalles`

id, institucion_id, cambio_horario_id, horario_base_id, docente_nuevo_id, bloque_nuevo_id, curso_nuevo_id, dia_nuevo, observaciones, aplicado, created_at, updated_at.

- PK (id)
- bloque_nuevo_id → bloques_horarios (id) · restrict
- cambio_horario_id → cambios_horario (id) · cascade
- curso_nuevo_id → cursos (id) · restrict
- docente_nuevo_id → docentes (id) · restrict
- horario_base_id → horarios_base (id) · cascade
- institucion_id → datos_institucionales (id) · cascade

### `cm_docente`

id, institucion_id, curso_materia_id, docente_id, vigente_desde, vigente_hasta, es_vigente, created_at, updated_at.

- Única (institucion_id, curso_materia_id, vigente_desde)
- PK (id)
- curso_materia_id → curso_materia (id) · cascade
- docente_id → docentes (id) · cascade
- institucion_id → datos_institucionales (id) · cascade

### `cursos`

id, institucion_id, anio, division, ciclo, turno, created_at, updated_at.

- Única (institucion_id, anio, division, turno)
- PK (id)
- institucion_id → datos_institucionales (id) · cascade

### `curso_materia`

id, institucion_id, curso_id, materia_id, horas_totales, espacio_fisico_id, created_at, updated_at.

- Única (institucion_id, curso_id, materia_id)
- PK (id)
- curso_id → cursos (id) · cascade
- espacio_fisico_id → espacios_fisicos (id) · set null
- institucion_id → datos_institucionales (id) · cascade
- materia_id → materias (id) · cascade

### `datos_institucionales`

id, nombre_institucion, slug, direccion, telefono, email, anio_maximo, tiene_turno_maniana, tiene_turno_tarde, tiene_contraturno_maniana, tiene_contraturno_tarde, genero_director, nombre_director, telefono_director, email_director, genero_vicedirector, nombre_vicedirector, telefono_vicedirector, email_vicedirector, activo, created_at, updated_at.

- Única (slug)
- PK (id)

### `docentes`

id, institucion_id, nombre, nombre_completo, dni, telefono, email, nacimiento, activo, created_at, updated_at.

- Única (institucion_id, dni)
- PK (id)
- institucion_id → datos_institucionales (id) · cascade

### `espacios_fisicos`

id, institucion_id, nombre, tipo, activo, created_at, updated_at.

- Única (institucion_id, nombre)
- PK (id)
- institucion_id → datos_institucionales (id) · cascade

### `failed_jobs`

id, uuid, connection, queue, payload, exception, failed_at.

- Única (uuid)
- PK (id)

### `horarios_base`

id, institucion_id, curso_id, curso_materia_id, bloque_id, dia_semana, vigente_desde, vigente_hasta, es_vigente, cambio_horario_id, created_at, updated_at.

- Única (institucion_id, curso_id, bloque_id, dia_semana, vigente_desde)
- PK (id)
- bloque_id → bloques_horarios (id) · restrict
- cambio_horario_id → cambios_horario (id) · set null
- curso_id → cursos (id) · cascade
- curso_materia_id → curso_materia (id) · set null
- institucion_id → datos_institucionales (id) · cascade

### `institucion_user`

id, institucion_id, user_id, activo, created_at, updated_at.

- Única (institucion_id, user_id)
- PK (id)
- institucion_id → datos_institucionales (id) · cascade
- user_id → users (id) · cascade

### `jobs`

id, queue, payload, attempts, reserved_at, available_at, created_at.

- PK (id)

### `job_batches`

id, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at.

- PK (id)

### `materias`

id, nombre, created_at, updated_at.

- Única (nombre)
- PK (id)

### `migrations`

id, migration, batch.

- PK (id)

### `model_has_permissions`

permission_id, model_type, model_id, team_id.

- PK (team_id, permission_id, model_id, model_type)
- permission_id → permissions (id) · cascade

### `model_has_roles`

role_id, model_type, model_id, team_id.

- PK (team_id, role_id, model_id, model_type)
- role_id → roles (id) · cascade

### `password_reset_tokens`

email, token, created_at.

- PK (email)

### `permissions`

id, name, guard_name, created_at, updated_at.

- Única (name, guard_name)
- PK (id)

### `roles`

id, team_id, name, guard_name, created_at, updated_at.

- PK (id)
- Única (team_id, name, guard_name)

### `role_has_permissions`

permission_id, role_id.

- PK (permission_id, role_id)
- permission_id → permissions (id) · cascade
- role_id → roles (id) · cascade

### `role_permission_presets`

id, role_name, permissions, created_at, updated_at.

- PK (id)
- Única (role_name)

### `sessions`

id, user_id, ip_address, user_agent, payload, last_activity.

- PK (id)

### `users`

id, name, email, email_verified_at, password, is_super_admin, remember_token, institucion_activa_id, created_at, updated_at.

- PK (id)
- Única (email)
- institucion_activa_id → datos_institucionales (id) · set null
