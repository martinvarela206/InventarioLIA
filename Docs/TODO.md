# TODO — Inventario LIA (Nexo LIA)

Tareas pendientes priorizadas de forma secuencial e incremental (esquema de datos → modelos/lógica → importación/permisos → controladores → vistas → verificación).

---

## Backlog Activo (Taller 02/12/2026)

### 3. Vistas de Tickets y Activos
- [ ] **feat(elementos-ui): reajustar vista de activo para separar Estados, Movimientos y Tickets (Primarios/Secundarios)**
  - **Diagnóstico:** `elementos/show.blade.php` mezcla movimientos y tickets en una sola línea de tiempo y no muestra tickets secundarios (reemplazos o tickets de sala donde el activo participó).
  - **Alcance:**
    - Actualizar `ElementoController@show` para cargar estados/movimientos y todos los tickets vinculados (primarios y secundarios).
    - Reajustar `elementos/show.blade.php` para mostrar de forma clara y diferenciada:
      1. **Estados** (estado operativo actual y transiciones/hitos de estado).
      2. **Movimientos** (traslados, préstamos, devoluciones, enmiendas y movimientos vinculados a tickets).
      3. **Tickets** asociados al activo, indicando explícitamente con badge si el ticket es **Primario** (aplicado sobre el activo) o **Secundario** (activo involucrado/reemplazante o ticket de sala).
