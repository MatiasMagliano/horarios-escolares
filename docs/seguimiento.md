# Seguimiento · Horarios Escolares

[Guía de trabajo](../AGENTS.md) · [Relevamiento](relevamiento.md) · [Inventario](inventario.md)

## Cómo retomar

Registrar cada pedido en la lista de trabajo con fecha, área y resultado esperado. Si amplía uno existente, actualizarlo y dejar constancia de la aclaración en la bitácora. Conservar los términos de Matías. Ante dos interpretaciones que cambien el resultado, marcar la duda y consultarla.

Al cambiar de tema, dejar en la tarea pausada el último avance comprobado y la acción siguiente. Marcar como terminado solo lo verificado. El orden de la lista no fija prioridades.

## Lista de trabajo

- [x] Ejecutar la suite con SQLite temporal y relevar el generador de grillas y su historial.
- [x] Contrastar permisos y PDF de curso en dos instituciones. Reproducir la activación de un cambio.
- [x] 11/12/2026 · Etapa 0 · Corregir la caché de cursos y superposiciones por institución. Cubrir A → B → A con pruebas.
- [x] 11/12/2026 · Etapa 1 · Revisar permutas temporales y diseñar [casos de prueba](pruebas-permutas.md).
- [x] 11/12/2026 · Confirmadas A–D en [pruebas de permutas](pruebas-permutas.md).
- [x] 11/12/2026 · Definidos ciclo lectivo, continuidad, frizado institucional y obligatoriedad de actas.
- [x] 11/12/2026 · Confirmados P30 y el alcance de las reasignaciones de docente y espacio.
- [x] 11/12/2026 · Matías aceptó P01–P35 como base de trabajo. Preparado el [diseño técnico](diseno-permutas.md).
- [x] 11/12/2026 · Etapa 1.1 · Simulación de solo lectura y pruebas de cálculo P01–P06, P18 y P22.
- [x] 11/12/2026 · Etapa 1.2 · Participantes, vista previa, acta única, permisos y frizado institucional.
- [x] 12/12/2026 · Rediseñar el punto 4 de permutas y explicar los conflictos de reserva.
- [x] 12/12/2026 · 1.3.1 · [Planificar la ocupación docente y los huecos](diseno-permutas.md#ocupacion-docente) y ampliar P02, P04 y P05. Plan revisado.
- [x] 12/12/2026 · 1.3.2 · Incorporar huecos seleccionables a las dos columnas para permutas asimétricas. Implementar avisos agrupados y grilla semanal por docente desde Docentes y la simulación. Conservar el borrador y verificar P02a–P02c, P04a y P05a–P05e.
- [x] 12/12/2026 · 1.3.2.a · Vista partida para cambios simples, con origen y disponibilidad del curso por día.
- [ ] 1.3.3 · Aplicar y restituir movimientos con SCD2. Probar transacciones y concurrencia en MariaDB (P10–P16 y P35).
- [ ] Prioridad baja · Evaluar cierre de divisiones con historial, cambios estructurales excepcionales y carga inicial por CSV.
- [ ] 11/12/2026 · Compartir calendario lectivo con alumnos.
- [ ] 11/12/2026 · Avisar vencimientos temporales con al menos siete días de anticipación. Tarjeta de dashboard propuesta en P23.
- [ ] Aplicar cambios con historial SCD2 y completar las permutas según los casos del [relevamiento](relevamiento.md#6-reglas-de-permuta-confirmadas).
- [x] 11/12/2026 · Etapa 0 · Limitar presets a roles nuevos y comprobar que se preserven personalizaciones.
- [ ] Diseñar e implementar alumnos por curso e institución.
- [ ] Definir e implementar acceso por DNI e inscripción pública a exámenes.
- [ ] Revisar el sembrado de docentes y la anulación en SQLite y MariaDB descartable.
- [ ] Confirmar autoría pendiente y conservación de actas.
- [ ] Completar los recorridos en navegador con datos de prueba y validar las acciones Livewire por rol.

## Procedencia de los cambios

Registrar por cambio o archivo la intervención manual, asistida o mixta, con un commit o confirmación de Matías. Cuando falte evidencia, dejarla por confirmar. Usar `git log --follow -- ruta` y `git show HASH` para reconstruir cambios.

| Commit | Participación documentada de Copilot |
| --- | --- |
| `41da186` | Asistente de generación de grillas, desde la configuración hasta las vistas |
| `84a95c7` | Ajustes en vistas de docentes y materias |
| `840ba34` | Archivos de idioma |
| `90694d7` | Revisión del README |

La coautoría corresponde a esas revisiones. Quedan por identificar las partes manuales y otras intervenciones asistidas, incluidas las posteriores sobre los mismos archivos.

## Registro de sesiones

Agregar entradas con fecha, cambio, evidencia y próximo paso. Mantener los pendientes en la lista anterior.

### 11/12/2026 · Relevamiento inicial sobre fc8a531

Se crearon las cuatro guías. MariaDB informa 21 migraciones aplicadas y ninguna pendiente. Pasaron 5 pruebas, incluidas las 3 de PermissionCatalogTest. Otras 23 fallaron por falta del controlador SQLite. Queda recuperar la ejecución completa antes de evaluar esos casos.

### 11/12/2026 · Relevamiento funcional y arquitectónico

Se documentaron rutas, permisos, esquema, flujos y resultados en [docs](relevamiento.md). Pasaron 28 pruebas con 76 aserciones usando pdo_sqlite temporal y compiló Vite. No se instaló la extensión de forma permanente. En ensayos aislados se reprodujeron el total de cursos de otra escuela y la grilla sin cambios tras activar un trámite. Próximo paso propuesto, aislar la caché del panel y probar la alternancia de escuelas.

### 11/12/2026 · Reglas aclaradas por Matías

Se registraron los tres entregables, los presets para roles nuevos y el origen real de los datos. Se corrigió la interpretación anterior de la activación. La grilla muestra la versión vigente y SCD2 conserva las anteriores. Se documentaron los casos de permuta y se compactaron las cuatro guías. Verificación documental de enlaces y reglas. Sigue pendiente implementar los cambios y aislar la caché del panel.

### 11/12/2026 · Continuidad entre pedidos

Verificado el commit `058346e` con las cuatro guías y los tres documentos. El árbol estaba limpio. Matías pidió conservar los pedidos aunque cambie el tema. Se actualizó el método de seguimiento y se revisó el diff. La corrección de caché sigue propuesta, sin cambios de código. Para retomarla, reproducir A → B → A con datos sintéticos en las dos tarjetas del panel.

### 11/12/2026 · Etapa 0 sobre 2c231fe

Codex reprodujo la mezcla de cursos y la sobrescritura de permisos. Se aislaron las dos tarjetas por escuela y se agregó invalidación al confirmar escrituras de los modelos relacionados. Los presets inicializan roles nuevos. La edición manual por escuela sigue disponible. Se adaptaron los seeders de roles y permisos.

Pasaron 31 pruebas con 98 aserciones en SQLite en memoria, incluidas [tarjetas](../tests/Feature/InstitutionDashboardTest.php) y [presets](../tests/Feature/RolePresetsTest.php). Vite compiló. Chromium con servidor PHP y SQLite temporal verificó ingreso, guardado y eliminación de preset y guardado institucional. Sin cambios en MariaDB. Pendiente validar el despliegue Apache con datos sintéticos. Próximo paso propuesto, definir pruebas de permutas y vigencia SCD2.

### 11/12/2026 · Etapa 1 · Diseño pendiente de aprobación

Verificado el commit `d43eefa`. Revisión estática de vista, componente, modelo e historial. La carga de detalles de permuta está bloqueada. La activación manual del trámite y la edición de celdas están separadas. Se documentaron 18 casos sin modificar código ni ejecutar operaciones sobre datos. Retomar con la aprobación de [pruebas de permutas](pruebas-permutas.md).

### 11/12/2026 · Confirmación anticipada, vencimientos y edición manual

Matías confirmó A–D. Se revisaron la vista y las acciones de HorarioCurso. El guardado directo puede sobrescribir la versión diaria y desvincular el trámite. Se agregaron P19–P26 al diseño. Pendiente acordar cómo se habilita y cierra la carga inicial. Sin cambios de código.

### 11/12/2026 · Continuidad y frizado institucional

Matías confirmó que el ciclo comienza el 1 de marzo, se mantiene la grilla y toda modificación posterior al frizado exige acta. Se revisaron año calendario, vigencias fijas y vías indirectas de edición. Se agregaron P27–P34. Pendiente resolver P30 y confirmar el reemplazo del editor por CSV. Solo documentación.

### 11/12/2026 · Alcance de cambios de horario

Matías confirmó continuidad del acta entre ciclos y separó suplencias y espacios de los movimientos de horario. Se corrigió P32 y se agregó P35. Revisados modelos, edición de asignaciones y claves foráneas. La baja física puede perder versiones. Las excepciones administrativas no bloquean las permutas. Próximo paso, confirmar los casos de movimiento y restitución. Solo documentación.

### 11/12/2026 · Diseño técnico de la etapa 1 sobre f557da1

Codex documentó la representación de movimientos, la aplicación y restitución por celda y la programación. Se incorporó la aclaración de Matías sobre clases solo de lunes a viernes. Pasaron las 31 pruebas existentes y un ensayo temporal de representación en SQLite con datos sintéticos. No se modificaron código ni esquema. Retomar con el primer bloque de pruebas del diseño.

### 11/12/2026 · Etapa 1.1 · Simulador de cambios y permutas

Codex implementó [cálculo y disponibilidad](diseno-permutas.md#etapa-11--simulación-implementada) sin modificar formularios ni persistir movimientos. Se añadieron 14 pruebas. Pasaron 45 pruebas y 176 aserciones en cada motor, SQLite en memoria y MariaDB descartable. Solo datos sintéticos. Hasta disponer de programación explícita se reserva preventivamente el destino firmado. Retomar con el formulario de etapa 1.2.

### 11/12/2026 · Etapa 1.2 · Formulario y frizado

Matías pidió implementar la etapa 1.2. Codex conectó el simulador al formulario y agregó el circuito de permutas hasta la firma. Se aplicó la migración incremental en MariaDB tras ensayarla con una escuela sintética. Las instituciones existentes quedaron frizadas. Se conservaron las versiones de horario.

Pasaron 55 pruebas y 288 aserciones por motor en SQLite en memoria y MariaDB descartable. Compilación Vite correcta. Chromium con datos sintéticos en servidor local verificó conflicto, permuta de dos módulos por tres, seis celdas, acta, autorización y adjunto. En Apache se verificó la redirección al ingreso sin usar cuentas reales. Retomar en 1.3 con la aplicación transaccional de los movimientos. La firma todavía deja la grilla intacta.

### 12/12/2026 · Revisión de usabilidad de la etapa 1.2

Matías señaló la dificultad de reconstruir una permuta desde un listado y de interpretar una reserva. Codex separó los módulos por docente y agregó intercambio de a pares con opción de mover módulos individuales. El aviso identifica curso, día, horas, trámite, estado y vigencia en el mismo formulario. La consulta del trámite informado fue de solo lectura.

Pasaron 56 pruebas con 307 aserciones por motor en SQLite y MariaDB aislados. Chromium completó dos pares y un módulo adicional hasta el adjunto, con control de ancho a 390 px. Pendiente la devolución de uso y la etapa 1.3.

### 12/12/2026 · Disponibilidad docente al permutar

Matías aprobó el diseño de dos columnas y pidió registrar la falta de contexto en los avisos. La consulta de solo lectura confirmó que el hueco del curso estaba ocupado para la docente en otro curso. Hay alertas de superposición, pero no se encontró una grilla semanal por docente. El simulador repite ambas franjas sin identificar la otra clase.

Para retomar, reproducir con datos sintéticos una permuta de tres módulos por dos y un hueco. El docente que se mueve tiene tres módulos consecutivos en otro curso. Verificar que el aviso explique el bloqueo en una sola franja, que la grilla docente coincida y que se respete el acceso por institución. Sin cambios de código en esta revisión.

### 12/12/2026 · 1.3.1 · Planificación de la ocupación docente

Verificado el commit `1eb29ba` de la interfaz de permutas con árbol limpio. Matías propuso separar planificación e implementación. Se documentaron el flujo, las reglas de consulta y cuatro casos de aceptación. Se propone reservar 1.3.3 para la escritura SCD2 y conservar 1.4 para programación y cierres. Próximo paso en 1.3.2 · empezar por reproducir P05a con datos sintéticos.

### 12/12/2026 · 1.3.1 · Huecos en permutas asimétricas

Matías señaló que el martes a las 07:10 no aparece en las columnas. Se verificó que el panel solo recorre clases asignadas. Se amplió la planificación para distinguir un hueco del curso de la disponibilidad docente. En 1.3.2 probar primero el armado válido de dos por tres (P02a), luego sus variantes (P02b) y el bloqueo por otro curso (P05a).

### 12/12/2026 · Revisión de 1.3.1

Se contrastó el plan con el simulador, el formulario y los permisos. Se añadieron P02c, P04a y P05e para cubrir el orden de selección, el curso donde se comprueba el hueco y los cambios de disponibilidad entre operaciones. Quedan nueve casos de aceptación para ejecutar en 1.3.2. Se propone reutilizar `schedules.view` y limitar el aviso si falta ese permiso. Sin cambios de aplicación ni de datos.

### 12/12/2026 · 1.3.2 · Ocupación docente y huecos

Matías confirmó `teachers.view` para la consulta. Codex incorporó [HorarioDocente](../app/Livewire/HorarioDocente.php) en Docentes y en las alertas del simulador, agrupación de conflictos y [huecos seleccionables](../app/Support/Horarios/HuecosPermuta.php). Se mantienen los permisos de escritura. Sin migraciones.

Pasaron 64 pruebas y 392 aserciones por motor en SQLite en memoria y MariaDB descartable. Compilación Vite correcta. Chromium con datos sintéticos verificó la permuta de dos por tres hasta la firma y la consulta desde Docentes. Con el hueco del martes a las 07:10, una clase simultánea en otro curso generó un aviso de 07:10 a 09:10. Se resaltaron tres módulos y se conservaron cinco movimientos al cambiar la fecha y cerrar. En Apache se comprobó la redirección al ingreso de ambas rutas. Próximo paso en 1.3.3 · aplicación y restitución SCD2.

### 12/12/2026 · 1.3.2.a · Cambios simples

Matías pidió extender la vista partida al punto 4 del cambio simple. Codex implementó [origen y destino](../resources/views/livewire/partials/traslado-modulos.blade.php) con observaciones y movimientos reversibles en el borrador. La disponibilidad del curso comparte la consulta de las permutas. La simulación comprueba también docente y espacio. Sin migraciones.

Pasaron 65 pruebas y 413 aserciones por motor en SQLite en memoria y MariaDB descartable. Compilación Vite correcta. Chromium con datos sintéticos verificó mover, quitar y volver a mover un módulo, además de completar un cambio simple y una permuta hasta la firma. Retomar en 1.3.3 con la aplicación y restitución SCD2.
