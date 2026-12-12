# Horarios Escolares · relevamiento funcional y arquitectónico

11/12/2026 · Código de referencia `fc8a531` · [Seguimiento](../AGENTS.md) · [Inventario de rutas, roles y tablas](inventario.md)

## Alcance confirmado de la primera versión

Matías indicó el 11/12/2026 que se debe preservar el funcionamiento actual. La instalación aún no se probó en producción. Contiene datos reales y los seeders escolares reproducen una fotografía de 2024. En el diagnóstico inicial se ejecutaron parcialmente esos seeders en memoria. Para nuevas pruebas usar datos sintéticos.

| Entrega | Qué existe | Qué falta |
|---|---|---|
| Actas de permuta | Estados comunes, detalles por hora y texto diferenciado | Representar el intercambio entre dos docentes, validar solapamientos y completar el recorrido del acta |
| Alumnos | Instituciones y cursos | Asociar alumnos a cursos dentro de su institución. Definir ciclo lectivo, pases e historial |
| Inscripción pública a exámenes | Catálogo de materias, cursos y acceso administrativo | Crear acceso único con DNI para alumnos y el recorrido de inscripción. Definir oferta, fechas, elegibilidad y comprobante |

No se localizaron módulos de alumnos ni de exámenes en rutas, aplicación, vistas o migraciones. Queda precisar si el DNI será el único dato ingresado o el identificador acompañado de una verificación de identidad. Mantener este acceso separado de la administración.

**Grilla vigente.** La pantalla y el PDF deben mostrar el último horario vigente. SCD2 conserva las versiones anteriores. La consulta separada del trámite permite ver el acta y su estado. La activación sin efecto observada para un cambio con inicio hoy requiere corrección.

## Evidencia y límites

| Comprobación | Resultado | Alcance |
|---|---|---|
| Laravel y MariaDB | 39 rutas propias, 21 migraciones aplicadas, 0 pendientes, 28 tablas | Metadatos, sin validar la calidad de los datos reales |
| PHPUnit 11 con PHP 8.4 | 28 pruebas, 76 aserciones, todas correctas | Autenticación, perfil, ejemplos y catálogo de permisos. No cubren el ciclo escolar completo |
| Vite | Compilación correcta en directorio temporal | No comprueba recursos externos, eventos JS ni presentación |
| Inicialización de una base vacía | Migraciones correctas. El sembrado completo falló en SQLite al buscar un docente | Se continuó con la carga parcial y registros de prueba. Falta repetir en MariaDB descartable |
| Solicitudes HTTP internas de Laravel | 15 páginas con 200, tres redirecciones y dos PDF con 200 | Superadministrador. Incluye panel, perfil, las 13 pantallas administrativas y las redirecciones de selección, cursos y espacios |
| Trámite generado en memoria | PDF del acta con 200, autorización, firma del modelo, activación y finalización | Se llamó al modelo sin subir archivo. No se verificó la carga ni la recuperación del firmado |
| Dos instituciones y un usuario con roles distintos | Cambiaron las capacidades y los PDF accesibles. Falló el total de cursos del panel | Sesiones preparadas en el test. Falta probar el selector desde el navegador |

La suite se ejecutó con `pdo_sqlite` cargado temporalmente para PHP CLI, sin instalarlo en el sistema. Los ensayos complementarios fueron diagnósticos temporales y quedan descritos abajo. No forman parte de las 28 pruebas. No se interactuó con una sesión real en Apache ni se validaron impresión visual, correo, móviles o concurrencia.

## Arquitectura y responsabilidades

Aplicación Laravel 12 con Livewire 4 y Eloquent sobre una base compartida. Las rutas de [web.php](../routes/web.php) montan vistas Blade o delegan en controladores. [auth.php](../routes/auth.php) concentra el acceso. La lógica está distribuida entre componentes, modelos y servicios en `app/Support`.

```mermaid
flowchart TD
  A[Apache2] --> B[Laravel y rutas web]
  B --> C[Autenticación y selección de institución]
  C --> D[Administración global]
  C --> E[Institución activa y permisos]
  D --> F[Blade y Livewire]
  E --> F
  E --> G[PdfController]
  F --> H[Constructores de grillas]
  G --> H
  F --> I[Modelos y consultas]
  H --> I
  F --> J[Detectores del panel y caché]
  J --> I
  I --> K[(MariaDB)]
  G --> L[DOMPDF y archivos firmados]
```

- **Presentación.** El layout autenticado trae Bootstrap, iconos, Trix y fuentes externas. El de invitados usa Vite, Tailwind y Alpine. Verificar funcionamiento con conectividad limitada. Revisar los modales y el editor al actualizar Livewire.
- **Interacción.** Hay 17 clases en `app/Livewire`. También contienen lógica PHP las vistas `livewire/curso-index`, `livewire/curso-materias`, `livewire/docente-index` y los formularios `components/curso-form` y `components/docente-form`. Revisar ambos lados de los eventos antes de cambiar un formulario.
- **Contexto.** [SetInstitucionActiva](../app/Http/Middleware/SetInstitucionActiva.php) toma la sesión o la preferencia del usuario, valida acceso y estado, establece el equipo de Spatie y actualiza la relación activa. [AppServiceProvider](../app/Providers/AppServiceProvider.php) persiste ese middleware en Livewire, comparte la institución con las vistas y concede las capacidades al superadministrador.
- **Persistencia.** Diez modelos usan [BelongsToInstitucion](../app/Models/Concerns/BelongsToInstitucion.php). Agrega el filtro y completa la institución al crear cuando existe contexto. Sin contexto el filtro se omite. Las consultas directas, seeders y tareas de consola deben especificar la institución cuando corresponda.
- **Salidas.** Los dos constructores de grillas alimentan pantalla y PDF. Los detectores del panel hacen consultas propias. Unificar el criterio de vigencia entre grillas, PDF, ocupación y alertas. En `routes/console.php` no se encontró una tarea que active o cierre cambios por fecha.

## Recorrido funcional

### 1. Ingreso, usuarios y permisos

El registro público está cerrado. Hay ingreso, recuperación y confirmación de contraseña, verificación de correo y perfil. El perfil requiere institución activa. El selector activa automáticamente una única escuela disponible y redirige al panel. Probar el caso sin instituciones y el de un rol sin permiso de panel.

`UsuariosAdmin` separa datos personales y accesos. Al guardar accesos reconstruye los roles por institución. Un rol recién creado recibe el preset personalizado o el predeterminado. `PermisosAdmin` edita un rol de una institución. `PermisosPresetsAdmin` guarda o elimina la plantilla y sincroniza todos los roles web del mismo nombre. Esto contradice la regla confirmada. El preset global debe inicializar solo roles nuevos. Guardarlo, modificarlo o eliminarlo debe conservar los permisos existentes. Asignar otro usuario a un rol existente tampoco debe reinicializarlo.

Revisar conjuntamente `UsuariosAdmin::sincronizarRoles` (ya distingue roles recién creados), `PermisosPresetsAdmin::sincronizarRolesExistentes`, el botón de aplicación en `PermisosAdmin` y `PermissionSeeder`, que sincroniza permisos del catálogo incluso para roles existentes.

| Perfil | Alcance predeterminado relevante |
|---|---|
| Superadministrador | Gestión global de escuelas, materias, usuarios, permisos y presets |
| Administrador institucional | Todos los permisos del catálogo en su equipo. Las rutas globales exigen además ser superadministrador |
| Preceptor | Consulta, alertas y exportación de grillas |
| Aprobador | Gestión docente, creación y autorización de cambios, activación y cierre |
| Secretario | Gestión de docentes y trámites, generación del PDF de acta y firma |

El [catálogo de 58 permisos](inventario.md#permisos-predeterminados) expresa valores iniciales. Por ejemplo, el secretario tiene permisos de materias pero la pantalla global exige superadministrador. `reports.generate` no tiene una ruta propia y la edición de celdas usa `schedules.update` también para asignar o vaciar. Acordar qué permisos deben producir diferencias visibles.

### 2. Escuela, plantillas y bloques

`InstitucionesAdmin` registra datos institucionales, equipo directivo, máximo de años, turnos y contraturnos. Al crear ofrece dos jornadas de ocho bloques con dos o tres recreos y una opción personalizada. [BloqueHorarioTemplateManager](../app/Support/Horarios/BloqueHorarioTemplateManager.php) distribuye clases y recreos, guarda la configuración y materializa los bloques por institución, turno y orden. Al editar la escuela completa turnos nuevos. `ConfiguracionBloqueHorario` permite ajustes individuales.

Los recreos no son editables como clases. Si faltan todos los bloques solicitados, consultar la grilla de curso puede inicializarlos. Probar un turno parcialmente configurado, el cambio de hora de un bloque usado y el intento de borrar uno referenciado. MariaDB restringe este último.

La baja de escuela muestra un resumen, protege la última activa y borra dependencias en una transacción. Antes de habilitarla con datos de trabajo, verificar qué se conserva de actas, archivos, roles y asignaciones. No se ejecutó la baja.

### 3. Oferta académica y personal

- `MateriasAdmin` mantiene el catálogo compartido. `CursosPanel` conduce a listado o materias por curso. El formulario calcula ciclo y sugiere división. El borrado de un curso tiene efectos en cascada según el [esquema](inventario.md#cursos).
- `docente-index` y `docente-form` administran nombres de grilla y acta, datos de contacto y estado. Comprobar qué pasa con asignaciones existentes al desactivar un docente.
- [curso-materias](../resources/views/livewire/curso-materias.blade.php) vincula curso, materia, horas y espacio. Versiona el docente en `cm_docente`. Al eliminar comprueba horarios vigentes. El espacio se guarda en la asignación y se comparte entre sus horas.
- `EspaciosFisicosAdmin` crea y edita espacios. `UtilizacionEspacios` selecciona espacios activos y permite filtrar los cursos afectados de lunes a viernes.

### 4. Horario base, ocupación y alertas

[HorarioCurso](../app/Livewire/HorarioCurso.php) selecciona curso, día y bloque. Valida que la materia corresponda al curso. Reutiliza la versión del día o cierra la previa al día anterior y crea otra. Vaciar una celda puede dejar una fila vigente con materia nula. La edición de celda y la asignación docente usan el 01/01/2026 como fecha mínima. Los alcances `vigente()` buscan la marca activa y el fin nulo, sin recibir una fecha de consulta.

| Consumidor | Regla actual | Caso a comprobar |
|---|---|---|
| HorarioCursoGridBuilder | Agrupa por turno, orden y día. Compara cantidad asignada con horas requeridas | Materias faltantes, exceso y celdas vacías |
| UtilizacionEspaciosGridBuilder | Agrupa conflictos por franja, orden y día de los cursos visibles | Misma hora con distinto orden y cursos ocultos |
| DocenteSuperposicionDetector | Agrupa docente, día e identificador de bloque | Turno y contraturno con bloques distintos que coinciden en el reloj |
| CursoAsignacionDetector | Cuenta materias y filas de horario vigentes | Una sola fila o una celda vacía puede dar apariencia de curso completo |
| CambioHorarioPendientesDetector | Cuenta estados. El panel lista hasta cinco borradores, autorizados o firmados | Actualización después de cada transición |

`TurnoHelper` vincula el contraturno de mañana con la franja tarde y viceversa. Si las escuelas ajustan horarios de inicio y fin, comparar intervalos reales puede dar resultados distintos de comparar números de bloque. Para permutas, el solapamiento debe advertirse y bloquear el avance.

### 5. Cambios, permutas y actas

[Componente](../app/Livewire/CambioHorario.php) · [Modelo](../app/Models/CambioHorario.php) · [PDF](../app/Http/Controllers/PdfController.php)

| Transición | Condición y efecto observado en código |
|---|---|
| Crear o editar borrador | Docente, curso y materia relacionados, período temporal o permanente. Los detalles eligen horario de origen, día y bloque destino |
| Preparar acta | Requiere detalles. Genera texto para Trix, permite editar y finalizar antes de guardar. Modificar detalles invalida el acta |
| Borrador → autorizado | Exige detalle, acta y permiso de aprobación |
| Autorizado → firmado | La interfaz pide PDF, JPG o PNG de hasta 5 MB. El modelo admite una ruta opcional |
| Firmado → activo | Comprueba detalles y otros cambios activos del mismo horario de origen. Registra usuario y fecha |
| Activo → finalizado | Registra cierre manual y actualiza el estado |
| Borrador o autorizado → anulado | Conserva el trámite y registra responsable y momento |

El PDF del acta asigna número al descargarse por primera vez, por escuela y año, dentro de una transacción. Descargar el firmado requiere permiso de consulta. Se usa `path_acta` en el disco `public`. No se encontró el enlace local `public/storage`. Revisar almacenamiento privado, conservación y limpieza si falla la firma. No se comprobó exposición pública.

La permuta modifica la redacción. El flujo principal guarda día y bloque, dejando docente y curso nuevos en nulo. No se identificó intercambio recíproco automático. `puedeActivarse()` compara el origen y usa el inicio como límite si el nuevo período no tiene fin. Probar un cambio permanente que comienza antes de otro ya activo y dos orígenes distintos con destino común.

### 6. Reglas de permuta confirmadas

- La permuta intercambia horas entre dos docentes, generalmente del mismo curso. Puede involucrar dos cursos por razones pedagógicas, disponibilidad docente o uso de un recurso compartido como el laboratorio.
- Cada materia conserva su carga semanal en [curso-materias](../resources/views/livewire/curso-materias.blade.php) (`horas_totales`). Puede mover parte o toda su carga. Las cantidades movidas pueden diferir si hay un módulo libre inmediatamente antes o después.
- Evaluar el resultado conjunto descontando los módulos liberados. Ante superposición, indicar el conflicto y bloquear el avance hasta elegir otra distribución.
- Hay una sola acta de permuta firmada por ambos docentes. La firma habilita la activación. Hasta entonces la grilla no cambia.
- Conservar borrador → autorizado → firmado → activo. Solo los cambios y permutas temporales pasan a finalizado. Anular sigue disponible desde borrador o autorizado. Finalizar la edición del texto del acta es una acción distinta.
- Temporal y permanente son duraciones excluyentes. Una permuta temporal puede adoptarse como permanente en otro ciclo lectivo.

### 7. Aplicación de cambios y pruebas propuestas

La grilla se versiona por celda en `horarios_base`. Al entrar en vigencia el cambio, cerrar las versiones desplazadas y registrar las nuevas vinculadas al trámite. Consultar por fecha para distinguir vigencias pasadas, actuales y futuras. Conservar el historial al terminar una permuta temporal.

**Propuesta técnica pendiente de implementación.** Revalidar disponibilidad y aplicar todos los movimientos y el estado en una transacción. Ante un conflicto, revertir el conjunto. Para un nuevo ciclo, vincular el nuevo trámite al anterior. Mantener los estados actuales y registrar los avisos a las áreas por separado.

| Caso | Resultado esperado |
|---|---|
| Matemática de 5 horas y Biología de 3 intercambian dos módulos cada una | Ambas conservan su carga semanal. El acta identifica los dos movimientos |
| Matemática mueve dos módulos de 40 minutos y Biología tres | Aceptar si el tercer módulo contiguo está libre. Bloquear si se ocupa |
| Dos cursos usan el laboratorio | Validar docentes, cursos y espacio en el resultado conjunto. Un conflicto impide aplicar ambas partes |
| Falta la firma de uno de los docentes | Impedir activación y conservar la grilla vigente |
| Cambio temporal | Comparar antes, durante y después. Al vencer, recuperar la distribución que corresponda sin perder versiones intermedias |
| Cambio permanente | Mostrarlo desde su vigencia y rechazar la transición a finalizado |
| Segunda modificación de una celda el mismo día | Definir si se requiere historial intradiario. Hoy se reutiliza la versión diaria y la clave única incluye la fecha de inicio |

Queda definir cómo se comprueban ambas firmas en el documento adjunto y si el inicio y el cierre temporal se ejecutan manualmente o por fecha.

## Hallazgos y pruebas de aceptación propuestas

| Orden | Evidencia | Criterio de cierre |
|---|---|---|
| 1 | [Cursos](../app/Livewire/DashboardCursosAsignacion.php) y [superposiciones](../app/Livewire/DashboardSuperposicionesDocentes.php) usan claves globales por 15 minutos. Reproducido en cursos. El panel de cambios ya incluye institución | Alternar A → B → A sin vaciar caché. Totales, pendientes y alertas corresponden a cada escuela y se actualizan después de editar |
| 2 | Activación comprobada sin efecto en la grilla. El método aislado `horarioEfectivo()` llama a `cambioActivoEnFecha()`, sin implementación localizada, y usa nombres distintos de las columnas del detalle | Verificar ambas partes de la permuta, las versiones históricas y la grilla vigente en pantalla y PDF |
| 3 | En SQLite, `DatabaseSeeder → EscuelaDemoSeeder → HorariosSeeder → BaseCursoSeeder::seedMaterias` se detuvo en línea 78 al buscar docente por nombre e institución | Comparar nombres y reglas de cotejo en ambos motores. Repetir carga en bases descartables y validar horas de los doce cursos convocados |
| 4 | La migración de anulación amplía el enum únicamente para el controlador mysql | Probar anulación en MariaDB y SQLite y documentar o resolver la diferencia |
| 5 | El guardado de presets sincroniza roles ya configurados en todas las escuelas | Conservar los dos roles personalizados al guardar y eliminar un preset. Solo un rol nuevo recibe la plantilla vigente |
| 6 | Cerrar una versión y crear la siguiente en `guardarCelda` son operaciones separadas. También se guarda la cabecera antes de persistir detalles | Ante un fallo intermedio conservar la versión válida y evitar trámites a medio guardar |
| 7 | `DocumentoCambio` y la relación `documento()` carecen de tabla correspondiente en el esquema observado. `CambioHorarioDetalle` tiene componente propio además del flujo integrado | Confirmar referencias y decidir si conservar, integrar o retirar. Evitar crear tablas por inferencia |

### Cómo repetir las comprobaciones principales

Usar una base de pruebas aislada y caché en memoria. Mantener las pruebas de negocio independientes del sembrado masivo.

1. **Panel y acceso.** Preparar un usuario preceptor en A y administrador en B. Crear 18 cursos en A y uno en B. Cargar el panel en A y luego B conservando la caché. Comparar `DashboardCursosAsignacion::cargarEstadisticas()` con `Curso::count()`. Se obtuvo 18/18 y 18/1. En ambos contextos el PDF propio dio 200, el ajeno 404 y la administración global 403. El permiso de edición cambió de denegado a permitido.
2. **Efectividad.** Crear una clase vigente el lunes y un cambio permanente desde hoy con detalle al martes en el mismo bloque. Guardar la salida de `HorarioCursoGridBuilder::build()`. Autorizar, firmar desde el modelo y activar con un usuario habilitado. Comparar la salida y releer los registros. Se obtuvo estado activo, detalle aplicado en 0, base en lunes y grilla idéntica. El modelo también permitió finalizar ese cambio permanente. Ambos resultados contradicen las reglas acordadas.
3. **Cobertura pendiente.** Repetir con carga real de un archivo ficticio, cambios temporales, permutas, dos usuarios simultáneos y un período sin fecha final. Probar desde navegador la selección de institución, edición de celdas, Trix y descarga. Verificar encabezados, márgenes, saltos de página y cursos filtrados.

## Historia y decisiones pendientes

| Etapa | Evidencia de Git |
|---|---|
| Grilla inicial, recreos y contraturnos | `2077b63`, `d4c5d16`, `5c4aefb`, `e9ec28b` |
| Separación de curso y materia, espacios y PDF | `f1206f1`, `100fe4c`, `c5a60da` |
| Rendimiento y multiescuela | `c4f08d0`, `5aef757`, `19e617a`, `ebcb7df` |
| Plantillas | `6f0c677` introdujo la inicial. `41da186` amplió la generación con Copilot. `4dd0894` también tocó el gestor |
| Trámites | `eac153e` modificó cambios y detalles pese al título sobre plantillas. `4266485` amplió el flujo |
| Permisos | `402ead4`, `b60e990`, `fc8a531` |

Las otras revisiones con coautoría explícita están en la [bitácora](seguimiento.md). Queda por identificar la autoría manual y mixta. Preservar todas las capas independientemente de su procedencia.
