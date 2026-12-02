# TODO — Inventario LIA (Nexo LIA)

Tareas pendientes priorizadas de forma secuencial e incremental (esquema de datos → modelos/lógica → importación/permisos → controladores → vistas → verificación).

---

## Backlog Activo (Taller 02/12/2026)

### 1. Correcciones Críticas de Acceso e Importación
- [ ] **feat(errors-ui): vistas de error HTTP integradas al layout (403, 404, 419, 429, 500, 503) y mensajes claros por rol**
  - **Diagnóstico:** No existe la carpeta `resources/views/errors/`, por lo que cualquier error HTTP (`403`, `404`, `419` sesión/CSRF expirada, `429` límite de intentos, `500`/`503`) muestra la página genérica de Laravel fuera del layout (sin navbar, footer ni navegación de retorno). Además, `CheckRole` (`No tienes los permisos...`), `CheckUserAdmin` (`User is not authorized.` en inglés) y otros controladores devuelven mensajes genéricos que no orientan al usuario sobre qué permiso requiere ni qué acción tomar, y `layouts/app.blade.php` accede a `$errors->any()` sin validar `isset($errors)`.
  - **Alcance:**
    - Proteger `$errors` en `layouts/app.blade.php` (`isset($errors) && $errors->any()`) para renderizado seguro en páginas de error (incluso sin sesión).
    - Crear vista parcial/componente reutilizable de error dentro de `resources/views/errors/` (`403.blade.php`, `404.blade.php`, `419.blade.php`, `429.blade.php`, `500.blade.php`, `503.blade.php`) extendiendo `layouts.app` (con navbar, footer, botones "Volver" / "Ir al Panel" / "Iniciar Sesión" y **cero** exposición de trazas, rutas internas o datos sensibles).
    - Mejorar los mensajes de `CheckRole` (mapeando nombres legibles de rol: ej. `rev` → *"Su usuario no cuenta con permisos de Revisor, solicite permisos para acceder a esta función"*), `CheckUserAdmin` (español y rol requerido), `CheckAppAdmin`, y controladores (`ElementoController`, `TicketController`, `ProfileController`, `AdjuntoController`) para mostrar orientación clara y segura en `403`/`404`.
    - Agregar tests Feature validando que `403`, `404` y `419`/`429` renderizan el layout completo (navbar + footer + mensaje amigable sin datos sensibles).

- [ ] **fix(import-ods): corregir parseo de columnas combinadas/vacías en `ImportarInventarioOdsCommand`**
  - **Diagnóstico:** `extraerValoresFila()` ignora nodos `table:covered-table-cell` y descarta celdas vacías repetidas intermedias (`$repeat > 1 && $val === ''`), desplazando los índices de columna en fila 1 (`Procesador`, `RAM`, `Disco`, `Año` quedan en índices `0..3`). Como consecuencia, en hojas como `Laboratorio` (CPU), `Procesador` toma el valor de la columna `N°` (ej. `7`).
  - **Alcance:** Reescribir `extraerValoresFila()` para procesar `table:table-cell` y `table:covered-table-cell` en orden preservando posiciones intermedias y recortando solo vacíos finales; ajustar `data_start_row` en `mapearColumnas()` cuando exista fila de subencabezados; agregar test de validación con `Docs/Inventario LIA.ods`.

### 2. Modelo de Datos y Lógica de Tickets Multi-Activo (Primario / Secundario)
- [ ] **feat(tickets): soporte de múltiples activos por ticket con rol primario/secundario**
  - **Diagnóstico:** Actualmente un ticket (`movimientos.tipo_movimiento = 'reparacion'`) solo admite un `elemento_id` único y no modela activos secundarios (reemplazos ni activos involucrados durante el historial de tickets de sala/infraestructura).
  - **Alcance:**
    - Crear tabla pivot `ticket_elementos` (`ticket_id`, `elemento_id`, `rol` [`primario` | `secundario`], `movimiento_id` nullable, `observacion` nullable, `created_at`) con migración e integridad referencial.
    - Migrar automáticamente los tickets existentes con `elemento_id` no nulo como `primario` en `ticket_elementos`.
    - Incorporar relaciones y helpers en `Movimiento` (`elementosVinculados`, `elementosPrimarios`, `elementosSecundarios`) y en `Elemento` (`ticketsPrimarios`, `ticketsSecundarios`, `todosLosTickets`).

- [ ] **feat(tickets): flujo de reemplazo de activos y vinculación de activos en historial del ticket**
  - **Diagnóstico:** Al responder o resolver un ticket con reemplazo o intervención sobre una sala, no existe acción para mover simultáneamente el activo primario (reemplazado) y el activo secundario (reemplazante), ni para vincular activos al historial de tickets generales/de sala.
  - **Alcance:**
    - Extender `TicketController@comentar`, `responder.blade.php` y `ResolverTicketAction` para permitir:
      1. Registrar reemplazo de activo (genera movimiento del activo primario y movimiento del activo secundario, vinculando este último como `secundario` al ticket).
      2. Vincular/mover un activo durante el seguimiento de un ticket de sala/infraestructura (registrándolo como `secundario` para ese activo).
    - Actualizar pruebas unitarias y Feature de tickets y movimientos.

### 3. Vistas de Tickets y Activos
- [ ] **feat(tickets-ui): mostrar solución marcada (truncada con `...`) en card y línea de historial en detalle**
  - **Diagnóstico:** `tickets/index.blade.php` no precarga `comentarios` ni muestra la respuesta marcada como solución (`es_solucion`), y `tickets/show.blade.php` no presenta una vista consolidada del historial cronológico completo del ticket (eventos, movimientos, reemplazos y activos involucrados).
  - **Alcance:**
    - En `TicketController@index`, hacer eager loading de la solución (`comentarios` / relación `solucionPropuesta`) y mostrar en cada card de `tickets/index.blade.php` la respuesta marcada como solución truncada con `...` (`Str::limit(..., 160, '...')`).
    - En `tickets/show.blade.php`, agregar sección/línea de **Historial del Ticket** (apertura, cambios de estado, respuestas, movimientos de activos primarios/secundarios y reemplazos) y listar todos los activos vinculados diferenciando **Primario** vs **Secundario**.

- [ ] **feat(elementos-ui): reajustar vista de activo para separar Estados, Movimientos y Tickets (Primarios/Secundarios)**
  - **Diagnóstico:** `elementos/show.blade.php` mezcla movimientos y tickets en una sola línea de tiempo y no muestra tickets secundarios (reemplazos o tickets de sala donde el activo participó).
  - **Alcance:**
    - Actualizar `ElementoController@show` para cargar estados/movimientos y todos los tickets vinculados (primarios y secundarios).
    - Reajustar `elementos/show.blade.php` para mostrar de forma clara y diferenciada:
      1. **Estados** (estado operativo actual y transiciones/hitos de estado).
      2. **Movimientos** (traslados, préstamos, devoluciones, enmiendas y movimientos vinculados a tickets).
      3. **Tickets** asociados al activo, indicando explícitamente con badge si el ticket es **Primario** (aplicado sobre el activo) o **Secundario** (activo involucrado/reemplazante o ticket de sala).
