# Horarios Escolares

Laravel 12 · Livewire 4 · Linux/Apache2 · MariaDB (`mysql`).

## Trabajo compartido

- Al empezar, revisar `git status --short` y `git log -1 --oneline`. Consultar el pendiente relevante en [seguimiento](docs/seguimiento.md). Preservar cambios locales y funcionalidad existente.
- Registrar cada pedido en seguimiento aunque cambie el tema. Si se interrumpe una tarea, anotar dónde quedó y cómo retomarla. Distinguir pedidos, propuestas y decisiones confirmadas.
- Al cerrar, actualizar allí pendientes y bitácora con fecha, cambio, verificación y próximo paso. Reservar AGENTS.md para reglas estables.
- Consultar según la tarea el [relevamiento](docs/relevamiento.md) o el [inventario de rutas, permisos y tablas](docs/inventario.md).

## Reglas

- Aislar datos, permisos y caché por institución. Presets solo para roles nuevos.
- Ciclo lectivo del 1 de marzo al último día de febrero siguiente. La grilla continúa entre ciclos. Tras el frizado institucional, mover una materia de día o bloque exige acta, incluso para superadministración. Reasignar docente o espacio sin mover la clase no la exige.
- Mostrar e imprimir la grilla vigente. Preservar historial SCD2. Aplicar [permutas](docs/relevamiento.md#6-reglas-de-permuta-confirmadas) con acta firmada por ambos docentes y sin solapamientos. Solo los temporales pasan a finalizado.
- La instalación contiene datos reales. Los seeders escolares reproducen 2024. Usar datos sintéticos aislados y proteger credenciales y datos personales.

## Verificación

- Confirmar `pdo_sqlite` y conexión efectiva en memoria antes de ejecutar `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`.
- Frontend · `npm run build` y recorrido en navegador desde Apache.
