# TODO Histórico — Inventario LIA (Nexo LIA)

Registro permanente de tareas completadas, verificadas y comiteadas.

---

## v1.15.0 (2026-12-02)
- **feat(elementos-ui): reajustar vista de activo para separar Estados, Movimientos y Tickets (Primarios/Secundarios)**
  - Se actualizó `ElementoController@show` para separar movimientos físicos, tickets asociados (primarios y secundarios) e historial de estados cronológico.
  - Se actualizó `resources/views/elementos/show.blade.php` incorporando resumen rápido en el panel lateral, pestañas dedicadas de **Estados** y **Tickets** (con distinción explícita **Ticket Primario** / **Ticket Secundario** y vista previa de solución), manteniendo la **Línea de Tiempo** con filtros interactivos.
  - Se agregó `tests/Feature/ElementoVistaEstadosMovimientosTicketsTest.php`.

## v1.14.0 (2026-12-02)
- **feat(tickets-ui): mostrar solución marcada (truncada con `...`) en card y línea de historial en detalle**
  - Se optimizó `TicketController@index` con eager loading de `comentarios.usuario` y `elementosVinculados.tipo`.
  - Se actualizó `resources/views/tickets/index.blade.php` para mostrar en cada card la respuesta marcada como solución truncada a 160 caracteres con `...` y badges de activos secundarios.
  - Se actualizó `TicketController@show` y `resources/views/tickets/show.blade.php` para mostrar el historial cronológico unificado del ticket y diferenciar activos **Primarios** y **Secundarios**.
  - Se agregó `tests/Feature/TicketUiSolucionEHistorialTest.php`.

## v1.13.0 (2026-12-02)
- **feat(tickets): flujo de reemplazo de activos y vinculación de activos en historial del ticket**
  - Se extendió `TicketController@responderForm` y `TicketController@comentar` para soportar `modo_movimiento` (`traslado`, `reemplazo` moviendo activo primario y secundario, y `vincular_secundario` para tickets de sala o activos adicionales).
  - Se actualizó `resources/views/tickets/responder.blade.php` con selectores dinámicos Alpine.js para reemplazo y vinculación de activos secundarios.
  - Se agregó `tests/Feature/TicketReemplazoYSecundariosTest.php`.

## v1.12.0 (2026-12-02)
- **feat(tickets): soporte de múltiples activos por ticket con rol primario/secundario**
  - Se creó la migración `2026_12_02_000001_create_ticket_elementos_table.php` con backfill automático de tickets existentes como `primario`.
  - Se creó el modelo `App\Models\TicketElemento` y se agregaron relaciones en `Movimiento` (`elementosVinculados`, `elementosPrimarios`, `elementosSecundarios`, `vincularElemento()`, `solucion_marcada`) y en `Elemento` (`ticketsVinculados`, `ticketsPrimarios`, `ticketsSecundarios`).
  - Se actualizó `AbrirTicketAction` para registrar automáticamente el vínculo `primario` al abrir un ticket sobre un activo.
  - Se agregó `tests/Feature/TicketMultiActivoModeloTest.php`.

## v1.11.1 (2026-12-02)
- **fix(import-ods): corregir parseo de columnas combinadas/vacías en `ImportarInventarioOdsCommand`**
  - Se reescribió `extraerValoresFila()` para procesar tanto `table:table-cell` como `table:covered-table-cell` en orden de documento, preservando celdas vacías intermedias y recortando únicamente las celdas vacías finales.
  - Se ajustó `mapearColumnas()` para avanzar `data_start_row = 2` cuando la fila 1 contiene subcabeceras (`Procesador`, `RAM`, `Disco`, `Año`).
  - Se agregó `tests/Feature/ImportadorOdsColumnasTest.php` verificando el mapeo exacto sobre `Docs/Inventario LIA.ods` y ausencia de valores numéricos espurios en `Procesador`.

## v1.11.0 (2026-12-02)
- **feat(errors-ui): vistas de error HTTP integradas al layout (403, 404, 419, 429, 500, 503) y mensajes claros por rol**
  - Se protegió `$errors` en `resources/views/layouts/app.blade.php` con `isset($errors)`.
  - Se creó `resources/views/errors/layout.blade.php` y las vistas `403`, `404`, `419`, `429`, `500` y `503` integradas con navbar y footer sin exponer información sensible.
  - Se mejoraron los mensajes de rol en `CheckRole`, `CheckUserAdmin` y `CheckAppAdmin` (ej. *"Su usuario no cuenta con permisos de Revisor, solicite permisos para acceder a esta función."*).
  - Se agregó `tests/Feature/ErrorPagesUiTest.php` verificando layout completo y mensajes seguros.

## v1.10.16 (2026-12-02)
- **fix(reportes): alinear UI de reportes con `role:rev` y verificar exportación CSV (roles disjuntos)**
  - Se mantuvo `role:rev` estricto en `routes/web.php` para `reportes.*` y `reportes.exportCsv`.
  - Se condicionó la visibilidad de los enlaces a `reportes.*` en `resources/views/dashboard/index.blade.php`, `resources/views/elementos/show.blade.php` y `resources/views/ubicaciones/index.blade.php` mediante `Auth::user()->hasRole('rev')`.
  - Se agregó `tests/Feature/ReportesPermisosCsvTest.php` verificando HTTP 200 para `flavia@lia.com` y `rev`, y HTTP 403 para roles sin `rev` en `reportes.*`.
