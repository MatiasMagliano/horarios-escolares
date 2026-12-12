# Seguimiento · Horarios Escolares

[Guía de trabajo](../AGENTS.md) · [Relevamiento](relevamiento.md) · [Inventario](inventario.md)

## Próximos pasos propuestos

- [x] Ejecutar la suite con SQLite temporal y relevar el generador de grillas y su historial.
- [x] Contrastar permisos y PDF de curso en dos instituciones. Reproducir la activación de un cambio.
- [ ] Corregir la caché de cursos y superposiciones por institución. Cubrir A → B → A con pruebas.
- [ ] Aplicar cambios con historial SCD2 y completar las permutas según los casos del [relevamiento](relevamiento.md#6-reglas-de-permuta-confirmadas).
- [ ] Limitar presets a roles nuevos y comprobar que se preserven personalizaciones.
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
