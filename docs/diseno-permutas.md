# Etapa 1 · Diseño técnico de cambios y permutas

Base `f557da1` · [Casos P01–P35](pruebas-permutas.md) · [Esquema actual](inventario.md#esquema-físico-de-mariadb) · [Seguimiento](seguimiento.md)

## Etapa 1.1 · Simulación implementada

[SimuladorCambioHorario](../app/Support/Horarios/SimuladorCambioHorario.php) recibe tipo, lista de movimientos, inicio, fin opcional y, al editar, el modelo del trámite que se excluye de las reservas. Invocar dentro de la institución activa con el equipo Spatie establecido. Exige acceso y permiso de creación o edición. El formulario debe obtener el trámite en el servidor.

```php
$resultado = app(\App\Support\Horarios\SimuladorCambioHorario::class)->simular(
    tipo: 'cambio',
    detalles: [[
        'horario_base_id' => $origen->id,
        'dia_nuevo' => 3,
        'bloque_nuevo_id' => $bloque->id,
    ]],
    desde: '2026-05-04',
    hasta: '2026-05-17',
);
```

- Para una permuta enviar **todos** los movimientos de ambas materias en una llamada. Las fechas son inclusivas. Omitir el fin para permanentes.
- Con éxito, `celdas` contiene solo posiciones modificadas con `curso_id`, `dia_semana`, `bloque_id`, `antes` y `despues`. Estos dos últimos son identificadores de curso-materia o nulo para una celda libre. La vista previa no crea versiones.
- Si falla la validación, `conflictos` agrupa mensajes por campo o causa y `celdas` queda vacío. La falta de acceso produce una excepción de autorización.
- [ModuloHorario](../app/Support/Horarios/ModuloHorario.php) distingue posición y franja de reloj. [DisponibilidadHoraria](../app/Support/Horarios/DisponibilidadHoraria.php) compara intervalos, docentes, espacios, cursos, solicitudes previas y restituciones previstas. Se considera contiguo un módulo que empieza al terminar otro, sin una pausa intermedia.
- **Decisión provisional.** Hasta contar con programación explícita, un trámite firmado reserva su destino durante su vigencia. Las solicitudes pendientes con idéntica fecha de inicio protegen origen y destino. Revisar esa distinción al incorporar la confirmación anticipada.
- [Pruebas de integración](../tests/Feature/SimuladorCambioHorarioTest.php) cubren el cálculo de P01–P06, P18 y P22. Aún falta integrar el formulario, revalidar bajo bloqueo antes de persistir y aplicar SCD2. El proceso programado necesitará separar la autorización interactiva del cálculo.

## Etapa 1.2 · Formulario y frizado implementados

En Cambios de horario → Nuevo cambio → Permuta, elegir dos docentes y sus asignaciones. Marcar un módulo por docente y pulsar «Intercambiar» para cada par. Para un módulo adicional, seleccionar una clase y un hueco contiguo en la columna opuesta. «Mover un módulo por separado» permite elegir manualmente el destino. Pulsar «Comprobar movimientos» al completar la propuesta. La comparación muestra las celdas afectadas antes y después. El formulario vuelve a simular al guardar y al autorizar. Las modificaciones del borrador quedan en memoria hasta guardar.

Generar y finalizar un acta única, guardar el borrador y autorizar. Secretaría imprime el PDF y adjunta la copia firmada en PDF, JPG o PNG de hasta 5 MB. La casilla registra la verificación humana de ambas firmas. Los adjuntos nuevos se guardan en almacenamiento privado. Las permutas quedan en firmado hasta implementar la aplicación SCD2 en 1.3.3.

Las instituciones existentes quedan frizadas al migrar. Las creadas con el modelo Institucion comienzan en carga inicial. El frizado abarca todos los cursos y se vuelve a comprobar al guardar. Superadministración puede frizar, pero no editar celdas.

<a id="ocupacion-docente"></a>
## 1.3.1 · Ocupación docente y permutas asimétricas

**Implementado en 1.3.2.** Mantener las dos columnas del intercambio. Ante una superposición, explicar quién está ocupado, en qué curso y materia, en qué turno y durante qué franja. Mostrar la vigencia cuando el conflicto solo cubra parte del período solicitado. Mantener el bloqueo.

1. En `DisponibilidadHoraria::comparar`, conservar los datos de la clase que impide el movimiento y el intervalo común de vigencia. Mantener compatibles los mensajes de validación del simulador. Agrupar por docente, curso, materia, turno, día, vigencia y origen de la ocupación. Unir únicamente franjas contiguas. Distinguir reservas de clases vigentes.
2. Desde el aviso, «Ver horario del docente» abre una vista de solo lectura dentro del formulario. Resaltar las celdas en conflicto y abrir en la primera fecha afectada. Al cerrar, conservar participantes, movimientos, fechas, observaciones y acta. Desde Docentes, reutilizar la vista con la fecha de hoy.
3. Mostrar la semana tipo vigente en la fecha elegida, con días en columnas y bloques por turno en filas. Identificar curso, división y materia. Distinguir huecos, recreos y reservas. Permitir cambiar la fecha sin alterar la solicitud. Si se trata de una propuesta todavía sin aplicar, identificarla por separado.
4. Compartir la consulta de ocupación entre grilla y simulador, respetando las vigencias del horario y de la asignación docente. Comparar horas reales incluso con bloques de distinto identificador. Limitar la consulta a la institución activa. Matías confirmó `teachers.view` para la grilla, además del acceso a la pantalla de entrada. Se conservan los permisos de escritura. Validar en servidor y ocultar el acceso cuando falte permiso.

**Huecos en las dos columnas.** Para armar un intercambio de dos por tres desde el mismo panel, completar cada tramo con los bloques de clase contiguos del curso y turno, antes y después. Identificar «Libre en el curso» y permitir elegirlo como destino del módulo adicional. El hueco no tiene docente, no aporta horas ni genera un movimiento inverso. Excluir recreos y señalar las reservas.

Ejemplo en 1.º A · Mostrar el martes 07:10–07:50 libre junto a las dos clases de 07:50–09:10. Permitir proponer el traslado de los tres módulos del miércoles a ese tramo completo y de las dos clases del martes a dos módulos del miércoles. Mostrar dónde queda el hueco resultante. Conservar las cargas de ambos docentes. Si el docente entrante está ocupado en otro curso, mantener visible el hueco del curso, explicar la superposición y bloquear la confirmación.

**Reglas de interacción de 1.3.2**

- Dos clases seleccionadas generan dos movimientos recíprocos. Una clase y un hueco generan uno solo. Permitir preparar el adicional antes o después de los pares. Deshabilitar dos huecos, orígenes ya usados y destinos duplicados. Al quitar un movimiento, recalcular los destinos disponibles. Validar la contigüidad del conjunto al comprobar la propuesta.
- Si participan dos cursos, cada clase conserva su curso. Identificar en pantalla el curso donde se busca el hueco y comprobar allí la franja de destino, aunque se muestre en la columna opuesta. Evaluar día y horas reales, turno y bloques habilitados. La disponibilidad del otro curso por sí sola no habilita el traslado.
- Consultar el período solicitado completo, incluidas las reservas aplicables y excluyendo el propio borrador. Al cambiar fechas o movimientos, descartar resultados anteriores. Revalidar en servidor al simular, guardar y autorizar. Si aparece una ocupación nueva, conservar la propuesta para corregirla y bloquear el avance.
- La simulación devuelve mensajes, deja vacía la vista previa cuando hay conflictos y entrega datos estructurados del conflicto para abrir la grilla y resaltar la franja sin interpretar el texto. Sin permiso de consulta, mantener el bloqueo con un aviso mínimo, sin exponer la clase ajena en la respuesta Livewire.

Verificar P02a–P02c, P04a y [P05a–P05e](pruebas-permutas.md#ocupacion-docente) en SQLite y MariaDB descartable y recorrer ambos accesos en navegador. La etapa incluye preparar y simular los movimientos sin escribir horarios. La aplicación y restitución de movimientos corresponde a 1.3.3.

## Decisión propuesta

Un trámite reúne un acta y todos los movimientos. Cada detalle mueve **un módulo de una materia de curso** desde una versión concreta de horario hacia otro día y bloque de ese mismo curso. En una permuta participan dos docentes. Si intervienen dos cursos, cada materia sigue perteneciendo a su curso. Se intercambian franjas, sin trasladar alumnos, cambiar designaciones docentes ni modificar aulas.

La cantidad de movimientos puede diferir de la cantidad de celdas que se versionan. Construir primero el resultado completo en memoria. Mostrarlo en la vista previa y usar el mismo cálculo al confirmar y al entrar en vigencia.

## Ejemplo verificable · P02 y P35

Un lunes de 1.º A. M identifica Matemática y B Biología. Las tres horas de Matemática de otros días permanecen intactas.

| Detalle | Materia | Origen | Destino |
|---|---|---|---|
| 1 | M | 1 | 4 |
| 2 | M | 2 | 5 |
| 3 | B | 4 | 1 |
| 4 | B | 5 | 2 |
| 5 | B | 6 | 3 |

| Vigencia de la grilla semanal | 1 | 2 | 3 | 4 | 5 | 6 |
|---|---|---|---|---|---|---|
| Hasta el 03/05/2026 | M | M | Libre | B | B | B |
| 04/05 al 17/05 inclusive | B | B | B | M | M | Libre |
| Desde el 18/05 | M | M | Libre | B | B | B |

Los cinco orígenes y cinco destinos forman seis celdas distintas. Registrar el módulo 6 libre evita que sobreviva una hora de Biología. El domingo 17 es el límite de vigencia del acta. Las clases solo se ubican de lunes a viernes. Si se asignó un suplente a Matemática el día 10, el día 18 se recuperan sus módulos con el suplente vigente.

## Persistencia y compatibilidad

| Lugar | Uso propuesto |
|---|---|
| `cambios_horario` | Mantener cabecera, solicitante, curso y materia principales, numeración, período, acta única, archivo y responsables. Conservar el circuito de cambio simple |
| `cambio_horario_detalles` | Una fila por movimiento. `horario_base_id` identifica el origen y su materia de curso. `dia_nuevo` y `bloque_nuevo_id` identifican el destino. Dejar `curso_nuevo_id` y `docente_nuevo_id` nulos. `aplicado` indica que el detalle llegó a ejecutarse |
| `horarios_base` | Historial de celdas por institución, curso, día y bloque. Conservar la clave única actual que suma fecha de inicio. Asociar cada nueva versión al trámite, incluidas las liberaciones y restituciones |
| `cm_docente` y `curso_materia` | Leer docente y espacio para calcular conflictos. Nunca reescribirlos desde una permuta |

### Ampliación propuesta mediante migración incremental

- En detalles, agregar `cm_docente_id` nullable con referencia restringida a la asignación de origen. Permite identificar a ambos participantes aunque después cambien docentes. Mantener en el acta el texto acordado. Comprobar que la asignación pertenece a la institución y materia de ese origen. Congelar la identificación al autorizar. No inferir el segundo docente a partir de la asignación actual al consultar un acta antigua.
- En cabecera, agregar `firmas_verificadas_en` para la declaración de Secretaría, `programado_por` y `programado_en` para distinguir confirmación y ejecución, y `incidencia` para explicar un bloqueo. Usar campos opcionales para compatibilidad. El responsable de verificar queda en `firmado_por`.
- Derivar «Programado» de firmado con programación confirmada y sin ejecución. Evitar ampliar el enum. Al ejecutar, conservar quién ordenó la operación y registrar la fecha efectiva. El cierre automático admite `finalizado_por` nulo. Mostrar la incidencia y excluir los bloqueados de reintentos automáticos hasta revisión.
- Evaluar índice por estado y fechas con datos de prueba. Verificar duplicados antes de agregar unicidad por trámite y origen. La clave actual de horarios no impide intervalos superpuestos con distintas fechas de inicio.
- No hace falta una segunda grilla. Para restituir, recuperar la versión previa de cada celda y tratar la ausencia de fila como libre. Proteger las versiones referenciadas frente a borrados en cascada. Antes de activar el proceso automático, identificar trámites heredados sin evidencia de aplicación. No ejecutar ni revertir esos registros por deducción.

## Reglas del cálculo

1. Resolver institución y permisos en servidor. Admitir una asignación en cambios simples y dos docentes en permutas. Obtener curso, materia y bloque desde los orígenes. Rechazar orígenes repetidos, destinos duplicados por curso, recreos, días fuera de 1–5, turnos no habilitados y movimientos sin efecto.
2. Construir el conjunto de celdas afectadas. Vaciar virtualmente todos los orígenes antes de ocupar los destinos. No sobrescribir una clase ajena. En P02 el módulo adicional debe ser libre y contiguo. Comparar antes y después por `curso_materia_id`, incluso si la carga inicial estuviera incompleta.
3. Verificar ocupación de curso, docente y aula por día e intervalos horarios. Dos intervalos chocan si el inicio de cada uno es anterior al fin del otro. Los bloques contiguos son compatibles. Incluir contraturnos y otros cursos. Considerar las reservas de trámites durante el intervalo solicitado y el retorno previsto de temporales.
4. En el alta, advertir y rechazar otra petición sobre la misma celda e inicio, excluyendo anuladas y el propio trámite. Al confirmar, reservar orígenes y destinos, incluso vacíos, a partir de los detalles. Revalidar bajo bloqueo al aplicar. No reservar indefinidamente la versión antigua de un permanente ya aplicado. Una modificación posterior parte de la nueva versión vigente.
5. Verificar archivo, declaración y correspondencia con el acta autorizada. Cambiar los detalles del borrador obliga a regenerarla. Si antes de comenzar cambió un firmante, proponer revisión sin aplicar automáticamente. Una suplencia posterior a la activación conserva el horario y se respeta al restituir.

## Escritura y recuperación

**Activación.** Para la primera versión se propone serializar escrituras por escuela. En una transacción de MariaDB bloquear la institución, después el trámite y las celdas en orden estable. Usar el mismo protocolo en todas las vías de escritura autorizadas. Así se cubre también una celda libre sin fila previa. Releer versiones, estado, asignaciones y reservas. Si ya se aplicó, devolver el resultado anterior. Si cambió el origen o hay conflicto, no escribir horarios.

Para cada celda cuyo contenido cambie, cerrar la versión previa al día anterior al inicio, sin borrar su vínculo original. Crear una nueva desde la fecha de efecto, incluso cuando queda libre. Rechazar una segunda versión con igual inicio. Actualizar detalles y estado en la misma transacción. Invalidar cachés tras confirmar. Ante cualquier excepción revertir todo y registrar la incidencia fuera de la transacción fallida.

**Vencimiento.** Solo para temporales aplicados. Bajo el mismo bloqueo, comprobar que las versiones actuales siguen perteneciendo al trámite. Cerrar al último día inclusive y crear desde el día siguiente las versiones de restitución. Recuperar únicamente la materia de curso anterior. Validar disponibilidad vigente y conservar asignaciones docentes y espacios actuales. Si se detecta una incompatibilidad, evitar pisar versiones ajenas y comunicar la incidencia. Finalizar una sola vez.

**Fechas.** Usar la fecha local de la escuela. Mantener los horarios futuros en los detalles hasta su aplicación. Para reconstruir una fecha consultar inicio menor o igual a la fecha y fin nulo o mayor o igual. El filtro actual `es_vigente` y fin nulo solo sirve para la última versión materializada. Excluir filas libres del recuento de clases. Alinear ambas grillas, PDF y detectores. Verificar el corte de ciclo sin truncar un acta el último día de febrero.

**Automatización.** Proponer una tarea Laravel con ejecución periódica y recuperación de pendientes al reiniciar. Procesar fechas en orden, cierres antes de altas de la misma fecha. Si un movimiento nuevo comienza justo al vencer otro sobre la misma celda, validar el resultado combinado y escribir una sola versión por celda y fecha. Hasta disponer de esa combinación, rechazar la programación incompatible con explicación. Evitar que una demora del proceso muestre horarios anteriores como actuales. Mostrar alerta de actualización pendiente y reintentar antes de dar por vigente la grilla. Los avisos de siete días del panel son independientes del proceso.

## Orden de implementación y comprobación

| Paso | Entregable | Casos |
|---|---|---|
| 1 | Cálculo de movimientos y conflictos con pruebas sintéticas, sin escribir horarios | P01–P06, P18, P22 |
| 2 | Captura de los dos participantes, vista previa y acta, permisos y frizado institucional | P07–P09, P17, P21, P24–P25, P31–P32, P34 |
| 3.1 | Plan de ocupación docente y huecos | P02a–P02c, P04a, P05a–P05e |
| 3.2 | Huecos seleccionables, avisos agrupados y grilla semanal por docente | P02a–P02c, P04a, P05a–P05e |
| 3.3 | Aplicación y restitución SCD2 en transacciones. Ensayar concurrencia en MariaDB descartable | P10–P16, P35 |
| 4 | Programación, cierres, incidencias, calendario y avisos | P19–P20, P23, P26–P30 |
| Independiente | Carga CSV de instituciones nuevas si se adopta | P33 |

### Evidencia del diseño

Se ensayó el ejemplo en SQLite en memoria sobre las migraciones actuales. Una prueba temporal con 57 aserciones insertó cinco detalles, simuló un fallo intermedio, verificó la reversión, escribió las seis posiciones previstas y leyó los cuatro límites de fecha. La restitución conservó al suplente. El ensayo usó resultados preparados a mano. Verifica que el esquema permite representarlos. Las etapas 1.1 y 1.2 cubren el cálculo y el circuito Livewire hasta la firma. Quedan pendientes la escritura SCD2, el planificador y la concurrencia real en MariaDB.
