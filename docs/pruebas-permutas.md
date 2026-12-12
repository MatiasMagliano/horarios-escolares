# Etapa 1 · Casos de prueba de cambios y permutas

11/12/2026 · Revisión `d43eefa` · **Base de trabajo aceptada por Matías.** Los casos describen resultados esperados. Ver [diseño técnico](diseno-permutas.md). [Seguimiento](seguimiento.md) · [Reglas del dominio](relevamiento.md#6-reglas-de-permuta-confirmadas)

## Cobertura de la etapa 1.2

[ActaPermutaTest](../tests/Feature/ActaPermutaTest.php) prueba la captura, los conflictos, la autorización, la firma, la anulación, el frizado y las reservas. P34 se ensayó en MariaDB descartable con cinco módulos preexistentes. Las comprobaciones de activación efectiva quedan para 1.3.3.

## Diagnóstico original en d43eefa

- Tipo y duración son independientes. [CambioHorario.php](../app/Livewire/CambioHorario.php#L69) acepta cambio o permuta y temporal o permanente. Para temporales exige fecha final igual o posterior al inicio.
- La [vista](../resources/views/livewire/cambio-horario.blade.php#L398) pospone expresamente las permutas. Cambiar el tipo limpia los detalles. [agregarDetalleCambio](../app/Livewire/CambioHorario.php#L211) solo permite cambios simples y [generarActa](../app/Livewire/CambioHorario.php#L723) exige detalles. El bloqueo figura desde `4266485`. Hay textos para permutas, pero el circuito de alta no llega a un acta completa.
- La [pantalla](../resources/views/livewire/cambio-horario.blade.php#L112) ofrece efectivizar y finalizar manualmente. El [modelo](../app/Models/CambioHorario.php#L206) registra estado, responsable y fecha. No crea versiones de horario ni restituye las anteriores. Admite finalizar permanentes. No se halló tarea programada para estos pasos.
- [HorarioCurso](../app/Livewire/HorarioCurso.php#L64) permite editar celdas manualmente y reutiliza la versión del día. Esa edición guarda el vínculo al trámite en nulo. El código no permite determinar si esa era la práctica de la escuela.

## Escenario sintético común

Escuela A, 1.º A. Matemática tiene cinco módulos semanales con docente M y Biología tres con docente B. El lunes hay seis módulos de 40 minutos sin recreos intermedios. Las otras tres horas de Matemática están fuera del ejemplo y deben quedar iguales. Ambos docentes y sus aulas están disponibles salvo indicación contraria. Cada caso parte del estado inicial.

| Lunes | 1 | 2 | 3 | 4 | 5 | 6 |
|---|---|---|---|---|---|---|
| Inicial | M | M | Libre | B | B | B |
| P01 · intercambio de dos por dos | B | B | Libre | M | M | B |
| P02 · intercambio de dos por tres | B | B | B | M | M | Libre |
| Tras vencer P02 sin otros cambios | M | M | Libre | B | B | B |

Vigencia propuesta del lunes 04/05/2026 al domingo 17/05/2026 inclusive. Comparar por fecha con reloj de prueba. Usar exclusivamente datos ficticios y bases descartables.
- Ingreso cambio manual: IMPOSIBLE DAR CLASES UN DOMINGO. Las clases son de lunes a viernes. La grilla es espećifica y rígida en ese aspecto

## Casos de aceptación

| ID | Acción o condición | Resultado que se debe comprobar |
|---|---|---|
| P01 | Permutar dos módulos de cada materia | Resultado P01. Los destinos liberados por la contraparte no generan falsos conflictos |
| P02 | Mover dos de Matemática y los tres de Biología | Resultado P02. El módulo 3 absorbe la diferencia y el 6 queda libre. Se conservan cinco y tres horas semanales |
| P03 | Repetir P02 con el módulo 3 ocupado por otra materia | Identificar la ocupación y exigir otro horario. Ninguna materia se desplaza implícitamente |
| P04 | Dos cursos de la misma escuela intercambian franjas de laboratorio. Cada curso tiene libre su nueva franja | Actualizar ambas grillas y la ocupación del laboratorio juntas. Repetir con un tercer curso ocupando el laboratorio y bloquear |
| P05 | En casos independientes, el docente, el curso o el aula tienen otra clase en destino | Advertir quién o qué se superpone y cuándo. Probar también bloques con distintos identificadores y horarios que se solapan |
| P06 | Repetir un origen, duplicar un destino en el mismo curso, elegir recreo, sábado o domingo, o perder una hora | Rechazar cada variante. No modificar la grilla |
| P07 | Generar, editar y autorizar el acta | Un documento con ambos docentes, cursos, materias, origen, destino y período. Cambiar un movimiento en borrador obliga a regenerar el acta |
| P08 | Intentar activar sin autorización, sin adjunto o con una sola firma | Bloquear cada intento. Solo el acta con ambas firmas habilita la activación. Firmar por sí solo no mueve horas |
| P09 | Anular en borrador o autorizado. Intentar anular tras firmar | Permitir los dos primeros y rechazar el último. Conservar la trazabilidad y la grilla |
| P10 | Efectivizar P02 firmado al inicio de vigencia | La confirmación aplica todos los movimientos. La grilla anterior sigue consultable. Las versiones nuevas identifican el trámite |
| P11 | Consultar el 03/05, 04/05, 17/05 y 18/05 | Inicial, P02, P02 e inicial respectivamente, si no interviene otro cambio. Verificar también un temporal de un solo día |
| P12 | Aplicar una permuta permanente y pedir su finalización | Sin fecha final. Rechazar el cierre en pantalla y servidor. Una decisión para otro ciclo conserva el antecedente temporal |
| P13 | Otra persona cambia origen o destino entre la firma y la activación | Revalidar antes de escribir. Ante incompatibilidad, conservar el trámite firmado, informar el conflicto y respetar el cambio ajeno |
| P14 | Simular un fallo después de escribir el primer movimiento | Revertir toda la operación, incluidas versiones, marcas de aplicación y estado. No publicar resultados parciales en caché |
| P15 | Doble clic, reintento o dos activaciones simultáneas sobre una misma celda | Una sola aplicación válida. Sin versiones duplicadas. Verificar concurrencia en MariaDB descartable |
| P16 | Durante un temporal se modifica una celda ajena y se intenta otro cambio sobre una afectada | Preservar la edición independiente. Bloquear la incompatible. Al vencer, nunca restaurar una copia completa de la grilla |
| P17 | Activar con rol sin permiso o con datos de otra institución | Denegar en servidor. Verificar que la escuela B y su caché permanezcan iguales |
| P18 | Repetir con cambio simple de un docente hacia una celda libre | Conservar el circuito de acta simple. Aplicar las mismas garantías de vigencia, permisos, cierre y reversión |

**Comprobaciones comunes.** Antes y después de cada caso comparar celdas, cargas, versiones y estado. Exigir como máximo una asignación por celda y fecha, intervalos sin solapamiento y trazabilidad de las celdas liberadas. Verificar consistencia entre curso, espacios, alertas y PDF. En rechazos, comparar contra el estado inmediatamente anterior al intento.

## Decisiones confirmadas por Matías · 11/12/2026

- **A.** Permitir la confirmación anticipada. La grilla y su PDF muestran la última versión vigente. Una fecha futura no adelanta el cambio.
- **B.** El último día es inclusivo. Al día siguiente se restituye la distribución correspondiente y se finaliza el trámite temporal sin intervención humana. Avisar con al menos una semana de anticipación.
- **C.** Secretaría imprime el acta, obtiene las firmas, adjunta el documento y confirma mediante una casilla que verificó las dos firmas de la permuta.
- **D.** Ante otra solicitud sobre la misma celda con igual fecha de inicio, advertir y descartar la nueva petición. Conservar la original. La fecha relevante es la de vigencia, no el día de carga.

## Casos adicionales para revisar

| ID | Acción o condición | Resultado esperado |
|---|---|---|
| P19 | Confirmar el viernes 01/05 la permuta que empieza el lunes 04/05 | Mostrarla como programada en trámites. Hasta el 03/05 sigue visible la grilla anterior. Desde el 04/05 se aplica una sola vez, sin otra confirmación |
| P20 | Vence el 17/05. Ejecutar el cierre dos veces el 18/05 y simular un reinicio tardío | El 17 sigue vigente. Desde el 18 se ve el horario correspondiente. El cierre automático deja un solo registro de finalización, sin duplicar versiones ni atribuir la acción a un usuario ficticio |
| P21 | Secretaría adjunta sin marcar la casilla o marca sin adjuntar. Luego aporta ambos | Bloquear los dos primeros intentos. En el tercero conservar documento, responsable y fecha. La declaración es humana |
| P22 | Dos peticiones distintas coinciden en celda de origen o destino y fecha de inicio | Indicar el trámite previo a quien pueda consultarlo y rechazar la nueva petición completa. No bloquear solicitudes independientes de ese día |
| P23 | Temporal con fin 17/05. Consultar el panel el 09, 10, 17 y 18 de mayo | Con ventana de siete días aparece el 10, sigue el 17 y sale el 18. Mostrar de inmediato los confirmados con menor anticipación. Excluir permanentes, anulados y otras escuelas |
| P24 | Iniciar una carga en una escuela nueva y frizar toda la institución desde otra sesión antes de guardar | Revalidar en servidor y rechazar el guardado, incluso para superadministrador. No perder el vínculo al acta ni versiones históricas |
| P25 | Intentar ocupar una celda libre reservada como destino o vaciar un origen comprometido | Bloquear ambas operaciones. Proteger también los módulos adicionales de permutas asimétricas |
| P26 | Confirmar el viernes y detectar una incompatibilidad antes del inicio | No aplicar movimientos parciales. Conservar la última grilla válida y avisar al responsable para resolver la incidencia |

## Propuestas pendientes de aprobación

**Edición manual.** La [vista](../resources/views/livewire/horario-curso.blade.php#L103) permite editar según `schedules.update`. [guardarCelda](../app/Livewire/HorarioCurso.php#L64) vuelve a exigir el permiso, pero no consulta trámites. Puede reutilizar la versión del día y borrar `cambio_horario_id` al actualizar o cerrar una versión. Ocultar el botón sería insuficiente.

**Política confirmada para P24–P25.** El frizado es simultáneo para toda la institución. Después, cada cambio de horario requiere acta, sin excepción administrativa. La grilla se conserva al cambiar de ciclo. Ver [reglas y dependencias](relevamiento.md#ciclo-lectivo-y-frizado-institucional).

**Propuesta de carga inicial.** Para una escuela nueva, importar un CSV a una vista previa. Validar referencias institucionales, cargas, recreos y conflictos. Mostrar errores por fila. Confirmar la carga completa en una transacción y frizar la institución. Retirar la edición directa una vez comprobado el reemplazo. La importación no debe permitir reemplazar una grilla frizada.

### Casos de ciclo y frizado para confirmar

| ID | Acción o condición | Resultado esperado |
|---|---|---|
| P27 | Consultar el 28/02/2027, 01/03/2027, 29/02/2028 y 01/03/2028 | Ciclos 2026, 2027, 2027 y 2028 respectivamente. Horarios y alumnos comparten el criterio |
| P28 | Pasar al ciclo siguiente con cambios permanentes y sin temporales | Mantener las versiones vigentes sin duplicar filas ni abrir la edición |
| P29 | Un temporal vence el último día de febrero | Sigue vigente ese día. El 1 de marzo se restituye solo lo afectado y se finaliza una sola vez |
| P30 | Un temporal del ciclo 2026 vence el 05/03/2027 | Confirmado. Mantenerlo hasta el 05/03 inclusive y restituir el 06/03. Conservar la referencia al acta original y mostrar el aviso a través del cambio de ciclo |
| P31 | Frizar A con dos cursos y mantener B en carga inicial | Ambos cursos de A quedan protegidos aun para superadministrador. B permanece independiente |
| P32 | Reemplazar al docente o asignar otra aula sin mover la clase | Conservar días, bloques y versiones de horario sin pedir acta. Actualizar asignación, alertas u ocupación según corresponda |
| P33 | Si se aprueba CSV, importar una fila inválida, corregir y repetir tras frizar | Primero informar la fila sin aplicar nada. Después cargar una sola vez y rechazar la reimportación |
| P34 | Adoptar una grilla existente al instalar la protección | Mantener horarios e historial sin reimportar ni dejar una ventana de edición directa |
| P35 | Una suplencia coincide con el traslado de una clase a otro bloque | Registrar al docente por separado. Exigir acta para el traslado. Al vencer el cambio temporal, restituir los módulos sin revertir la asignación docente vigente |

**Avisos.** Para P23, tarjeta «Próximos vencimientos» en el dashboard junto a cambios pendientes. Filtrar por institución activa y permiso de consulta, ordenar por vencimiento y mostrar fecha, días restantes, curso y enlace al trámite. El aviso no ejecuta el cierre. El panel solo informa a quienes ingresan.

**Etapa 1.1.** Se automatizó el cálculo de P01–P06, P18 y P22 con [datos sintéticos](../tests/Feature/SimuladorCambioHorarioTest.php). Quedan para etapas posteriores el formulario, las actas, la persistencia y las pruebas de concurrencia.

<a id="ocupacion-docente"></a>
## 1.3.2 · Permutas asimétricas y ocupación docente

Cobertura en [ActaPermutaTest](../tests/Feature/ActaPermutaTest.php) y [SimuladorCambioHorarioTest](../tests/Feature/SimuladorCambioHorarioTest.php), con recorridos complementarios en Chromium. Usar datos sintéticos. En todos los casos comprobar que consultar o cerrar la grilla conserva el trámite y las versiones de horario.

| Caso | Escenario | Resultado esperado |
|---|---|---|
| P02a | En un curso con martes 07:10 libre y dos clases de 07:50 a 09:10, intercambiar con tres módulos del miércoles de 07:10 a 09:10. Ambos docentes disponibles | Desde las dos columnas, elegir el hueco inicial y armar los cinco movimientos sin recurrir a «Mover un módulo por separado». La vista previa muestra seis celdas, el nuevo hueco del miércoles y las cargas intactas |
| P02b | Repetir con hueco al final y con participantes invertidos. Luego sustituir el hueco por un recreo, una clase ajena o una reserva | Admitir el hueco final en cualquiera de las columnas. Impedir usar como libre un bloque inhabilitado, ocupado o reservado |
| P02c | Elegir primero el hueco adicional y después los pares. Repetir en orden inverso. Intentar seleccionar dos huecos, reutilizar un destino y quitar el adicional | Ambos órdenes producen la misma grilla. Se impiden combinaciones inválidas. Quitar el adicional libera su destino y descarta la vista previa |
| P04a | Dos cursos intercambian franjas. El módulo adicional está libre en el curso opuesto y ocupado en el curso de la clase que se mueve. Invertir la disponibilidad | Se decide por el curso que conserva la clase. La interfaz lo identifica. Comprobar también cada movimiento recíproco en su propio curso |
| P05a | Intercambiar tres módulos del miércoles por dos del martes y un hueco inicial en el curso. El docente ya dicta otra materia en otra división el martes de 07:10 a 09:10 | El hueco sigue visible como libre en el curso. Un aviso identifica al docente, materia, curso, división, turno y franja completa. Se resaltan los tres módulos y se impide continuar |
| P05b | Repetir con recreo intermedio, distinta materia o vigencias diferentes. Probar también una coincidencia parcial con otro identificador de bloque | Separar avisos cuando cambia la clase, la vigencia o hay una interrupción. Detectar el solapamiento horario real |
| P05c | Consultar desde la simulación y desde Docentes. Cambiar la fecha al día siguiente del fin de una suplencia | Para igual fecha coinciden ambas vistas. Al cambiar la fecha se respeta la nueva asignación. Al volver se conservan los datos del formulario |
| P05d | Intentar abrir la grilla sin `teachers.view` o con un docente de otra institución, incluso invocando la acción directamente | Denegar el acceso sin revelar ocupaciones ajenas. El conflicto continúa bloqueando la permuta |
| P05e | Después de simular, otra sesión reserva el destino durante parte del período. Repetir entre guardado y autorización. Cambiar las fechas para eliminar el solapamiento | Se rechaza la transición con la información permitida y se conserva la propuesta. Al cambiar fechas se limpia el aviso anterior y se vuelve a comprobar sin contar el propio borrador |
