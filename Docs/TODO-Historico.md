# TODO Histórico — Inventario LIA (Nexo LIA)

Registro permanente de tareas completadas, verificadas y comiteadas.

---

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
