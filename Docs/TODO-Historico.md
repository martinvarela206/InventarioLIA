# TODO Histórico — Inventario LIA (Nexo LIA)

Registro permanente de tareas completadas, verificadas y comiteadas.

---

## v1.10.16 (2026-12-02)
- **fix(reportes): alinear UI de reportes con `role:rev` y verificar exportación CSV (roles disjuntos)**
  - Se mantuvo `role:rev` estricto en `routes/web.php` para `reportes.*` y `reportes.exportCsv`.
  - Se condicionó la visibilidad de los enlaces a `reportes.*` en `resources/views/dashboard/index.blade.php`, `resources/views/elementos/show.blade.php` y `resources/views/ubicaciones/index.blade.php` mediante `Auth::user()->hasRole('rev')`.
  - Se agregó `tests/Feature/ReportesPermisosCsvTest.php` verificando HTTP 200 para `flavia@lia.com` y `rev`, y HTTP 403 para roles sin `rev` en `reportes.*`.
