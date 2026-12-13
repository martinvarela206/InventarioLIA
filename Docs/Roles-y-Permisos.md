# Guía de Roles, Permisos y Funcionalidades — Nexo LIA

**Sistema:** Nexo LIA — Gestión de Inventario, Trazabilidad y Soporte Técnico  
**Institución:** Laboratorio de Informática Aplicada (LIA) — Facultad de Ciencias Exactas, Físicas y Naturales (UNSJ)

---

## 1. Modelo de Control de Acceso Basado en Roles (RBAC)

El sistema **Nexo LIA** separa el **cargo institucional** de cada integrante (Director, Secretaria, Coordinador de Área, JTP, Ayudante de 1ra o 2da, Becario, Pasante) de sus **roles operativos dentro del software**.

Este diseño responde a tres principios fundamentales:

- **Acceso Restringido bajo Autenticación:** Sin iniciar sesión, un visitante externo únicamente puede visualizar la portada institucional pública (`/`). Ningún listado de inventario, ficha técnica, ticket ni reporte es accesible sin cuenta activa y rol asignado.
- **Roles Modulares y Acumulables (Multirrol):** Los roles no se pisan entre sí; cada rol habilita un conjunto específico de capacidades operativas y un mismo usuario puede poseer simultáneamente todos los roles que requiera su función en el laboratorio.
- **Aprobación Previa Obligatoria:** Toda persona que se registra en el sistema ingresa con su cuenta inactiva y el rol base `registered`, quedando sin acceso a los módulos internos hasta que un Administrador de Usuarios (`user_admin`) verifique su identidad, active la cuenta y le otorgue los roles pertinentes.

---

## 2. Catálogo de Roles y Funcionalidades Habilitadas

### 2.1. Usuario Registrado (`registered`)
Rol base asignado automáticamente al completar el formulario de registro.

- **Funcionalidades habilitadas:**
  - Visualización de la pantalla informativa de bienvenida y avisos de seguridad informática (`/bienvenida`) mientras aguarda asignación de permisos operativos.
  - Gestión de sus datos personales de contacto, fotografía de perfil y cambio de contraseña propia (`/profile`).
- **Restricciones:**
  - No tiene acceso al Dashboard, inventario, movimientos, tickets, auditorías ni reportes.

### 2.2. Revisor / Auditor (`rev`)
Rol orientado a la inspección patrimonial, consulta de trazabilidad, relevamiento en sala y emisión de informes oficiales.

- **Funcionalidades habilitadas:**
  - Acceso al **Dashboard Operativo** (`/dashboard`) con indicadores generales y distribución de activos por sala.
  - Consulta en modo lectura del **Catálogo de Inventario** (`/elementos`), filtros dinámicos, fichas técnicas, historial de movimientos (`/movimientos`), exportación CSV e impresión del listado.
  - Acceso exclusivo al **Centro de Reportes Oficiales** (`/reportes`), generación de vistas de **Auditoría de Sala en formato A4 imprimible** y descarga de reportes completos en CSV.
  - Apertura de **Tickets de Incidencia** (`/tickets/create`, tanto sobre equipos como de infraestructura general), consulta de la bandeja de tickets (`/tickets`), descarga de informes PDF de tickets y participación con comentarios/fotos en el seguimiento.
  - Ejecución de sesiones de **Auditoría Física de Ubicación** (`/auditorias`) para verificar puestos en laboratorio y reportar inconsistencias *in situ*.
- **Restricciones:**
  - No puede crear, editar ni dar de baja elementos del inventario.
  - No puede registrar traslados físicos ni préstamos externos.
  - No puede marcar soluciones técnicas ni cerrar o reabrir tickets.

### 2.3. Subtécnico / Técnico Junior (`subtec`)
Rol de soporte técnico supervisado para diagnóstico e intervención en mesa de ayuda sin mutación directa de inventario físico.

- **Funcionalidades habilitadas:**
  - Acceso al Dashboard, consulta del catálogo de activos y consulta del historial de movimientos.
  - Apertura de tickets técnicos, seguimiento en bandeja (`/tickets`), publicación de diagnósticos con evidencias fotográficas, vinculación de áreas de especialidad y **marcación de propuestas de solución técnica** (`solucionado`).
  - Participación en sesiones de auditoría física de salas (`/auditorias`).
- **Restricciones:**
  - No puede registrar movimientos físicos de traslado, préstamos externos ni devoluciones.
  - No puede cerrar ni reabrir tickets, ni declarar bajas patrimoniales.

### 2.4. Técnico Operativo (`tec`)
Rol de operación técnica cotidiana para logística interna, préstamos y mantenimiento activo en taller o salas.

- **Funcionalidades habilitadas:**
  - Acceso al Dashboard, consulta integral del inventario e historial de movimientos.
  - Operación completa del módulo de **Movimientos y Préstamos** (`/movimientos/rapido`):
    - Traslados internos de equipos entre laboratorios, oficinas, depósitos y puestos de trabajo.
    - Registro de **préstamos externos** a docentes, investigadores o cátedras.
    - Registro de **devoluciones (check-in)** y reingreso de equipos prestados a sala activa.
    - Registro de **enmiendas / correcciones auditadas** sobre movimientos previos sin alterar la trazabilidad histórica.
  - Apertura y gestión técnica de **Tickets**: publicación de respuestas, propuestas de solución técnica, vinculación de áreas y asociación de movimientos operativos (traslados a taller, reemplazos de equipos y vinculación de activos secundarios durante la reparación).
  - Ejecución de auditorías físicas de ubicación (`/auditorias`).
- **Restricciones:**
  - No puede dar de alta nuevos activos, editar fichas maestras ni administrar el catálogo de tipos o salas.
  - No puede realizar el **cierre formal** o **reapertura** de tickets ni declarar **bajas patrimoniales** (facultades exclusivas de `asset_admin`).

### 2.5. Administrador de Activos / Patrimonio (`asset_admin`)
Rol de máxima autoridad patrimonial sobre el parque informático, su taxonomía, espacios físicos y ciclo de vida definitivo.

- **Funcionalidades habilitadas:**
  - **Alta de nuevos activos** (`/elementos/create`) con asignación oficial de identificadores (`Nº LIA` / `Nº UNSJ`), especificaciones técnicas y movimiento inicial automático.
  - **Edición maestra de fichas técnicas** (`/elementos/{id}/edit`), garantías, números de serie y atributos dinámicos.
  - **Baja patrimonial definitiva** de activos obsoletos o irreparables, con registro inmutable en el historial.
  - **Cierre formal y reapertura exclusiva de Tickets Técnicos**: validación final de las soluciones propuestas por técnicos/subtécnicos, cierre definitivo del ticket (o declaración de baja patrimonial irreparable) y reapertura en caso de requerir nueva intervención.
  - Administración del catálogo maestro de **Tipos de Hardware y Atributos Técnicos** (`/tipos`).
  - Administración del catálogo de **Salas y Espacios Físicos** (`/ubicaciones`), incluyendo archivado histórico de salas en desuso y ejecución del **Asistente de Reubicación por Lote** (`/ubicaciones/reubicar`) para activos en estado de limbo.
  - Supervisión y cierre de sesiones de auditoría física de ubicación.
- **Restricciones:**
  - No administra cuentas de usuarios ni parámetros institucionales del portal público (salvo que posea además `user_admin` o `app_admin`).

### 2.6. Administrador de Usuarios (`user_admin`)
Rol responsable de la gobernanza de identidades, habilitación de accesos y trazabilidad laboral del personal del LIA.

- **Funcionalidades habilitadas:**
  - Gestión del padrón de **Usuarios** (`/users`): aprobación y activación de cuentas nuevas, suspensión/reactivación inmediata de cuentas (con revocación automática de sesiones activas) y edición de perfiles institucionales.
  - **Asignación y revocación de roles operativos** (`registered`, `rev`, `subtec`, `tec`, `asset_admin`, `user_admin`).
  - Gestión de la **Trayectoria Institucional** de cada integrante (`/users/{id}/trayectoria`), registrando períodos de pasantías, becas y cargos desempeñados.
  - Consulta del **Reporte de Actividad por Usuario** (`/users/{id}/reporte`), consolidando tickets, movimientos y reportes asociados al colaborador.
  - Ejecución del procedimiento legal de **Borrado de Huella Digital / Anonimización** (`/users/{id}/anonimizar`) conforme a la Ley 25.326 para ex-colaboradores con más de 6 años desde su desvinculación, preservando la integridad histórica del inventario.
- **Restricciones:**
  - No puede auto-modificar sus propios roles, desactivar su propia cuenta ni otorgar/revocar el rol `app_admin`.

### 2.7. Administrador de Aplicación (`app_admin`)
Rol de configuración institucional del sistema y administración de contenidos del portal público (`/app-admin`).

- **Funcionalidades habilitadas:**
  - Administración de los catálogos institucionales de **Carreras Académicas** (`/app-admin/carreras`) y **Cargos del Laboratorio** (`/app-admin/cargos`).
  - Administración del catálogo de **Ámbitos de Tickets Generales** (`/app-admin/ambitos-tickets`) para incidencias edilicias, redes, mobiliario o servicios.
  - Configuración y visibilidad de **Plantillas de Reportes Institucionales** (`/app-admin/reportes`), incluyendo la opción *"Guardar Vista como Reporte"* directamente desde filtros del inventario.
  - Administración del contenido dinámico de la portada pública (`/`):
    - **Espacios y Laboratorios** (`/app-admin/espacios`).
    - **Autoridades y Personal Destacado** (`/app-admin/personal`).
    - **Feed de Actividades y Novedades** (`/app-admin/actividades`).
    - **Carrusel de Avisos de Seguridad Informática** (`/app-admin/avisos`).
  - Único rol autorizado para asignar o revocar el rol `app_admin` en la gestión de usuarios (en combinación con acceso a `/users`).

---

## 3. Matriz Comparativa de Permisos por Funcionalidad

| Módulo / Acción en el Sistema | `registered` | `rev` | `subtec` | `tec` | `asset_admin` | `user_admin` | `app_admin` |
| :--- | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| Editar perfil propio y contraseña (`/profile`) | Sí | Sí | Sí | Sí | Sí | Sí | Sí |
| Ver Dashboard, catálogo y fichas de activos | — | Sí | Sí | Sí | Sí | Sí | Sí |
| Alta y edición maestra de activos (`/elementos`) | — | — | — | — | **Sí** | — | — |
| **Declarar Baja Patrimonial de activos** | — | — | — | — | **Sí (Exclusivo)** | — | — |
| Gestionar Tipos, Atributos y Salas (`/tipos`, `/ubicaciones`) | — | — | — | — | **Sí** | — | — |
| Registrar traslados, préstamos, devoluciones y enmiendas | — | — | — | **Sí** | — | — | — |
| Abrir tickets, comentar y adjuntar fotos (`/tickets`) | — | Sí | Sí | Sí | Sí | Sí | Sí |
| Proponer solución técnica en tickets (`solucionado`) | — | — | Sí | Sí | Sí | — | — |
| Asociar movimientos / reemplazos dentro de un ticket | — | — | — | Sí | Sí | — | — |
| **Cerrar formalmente y reabrir tickets** | — | — | — | — | **Sí (Exclusivo)** | — | — |
| Realizar Auditorías Físicas interactivas (`/auditorias`) | — | Sí | Sí | Sí | Sí | Sí | Sí |
| Centro de Reportes Oficiales, A4 y CSV (`/reportes`) | — | **Sí** | — | — | — | — | — |
| Aprobar usuarios, gestionar roles, trayectoria y huella (`/users`) | — | — | — | — | — | **Sí** | — |
| Configurar catálogos institucionales y portada (`/app-admin`) | — | — | — | — | — | — | **Sí** |

> **Nota sobre perfiles combinados:** Dado que cada rol habilita estrictamente su ámbito funcional, para que un Administrador de Activos también registre préstamos diarios o consulte reportes oficiales, se le asignan en conjunto los roles correspondientes (`asset_admin` + `tec` + `rev`, además de mantener `registered` para la edición de su perfil personal).

---

## 4. Asignación Multirrol Recomendada según Función en el LIA

| Perfil Institucional en el Laboratorio | Combinación de Roles Recomendada |
| :--- | :--- |
| **Dirección General del LIA** | `registered` + `app_admin` + `user_admin` + `asset_admin` + `tec` + `rev` |
| **Coordinadores de Área (Hardware / Software / Redes)** | `registered` + `asset_admin` + `tec` + `rev` |
| **Técnicos Operativos de Laboratorio** | `registered` + `tec` + `rev` |
| **Ayudantes Estudiantiles en Soporte Inicial** | `registered` + `subtec` + `rev` |
| **Pasantes, Becarios de Relevamiento o Auditores** | `registered` + `rev` |
| **Ingresantes Pendientes de Alta** | `registered` *(cuenta inactiva hasta validación de `user_admin`)* |
