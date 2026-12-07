# Tareas 001 — Análisis de ventas por día de la semana

**Spec:** [spec.md](spec.md) · **Plan:** [plan.md](plan.md)

> **Revisión 1:** las fases 3 y 6 ya están implementadas, pero el análisis de SuperAdmin pasa de página propia a sección del detalle del tenant. Lo que cambia está en la **Fase 7** (plan §12). Las tareas T301, T302, T303 y T601–T606 quedan reemplazadas por ella.
>
> **Revisión 2:** se quitan la selección de días de la semana y el rango libre de fechas (periodo solo mes o año). Lo que cambia está en la **Fase 8** (plan §13); afecta a T105, T106, T201, T203, T206, T402, T403, T404, T405, T406, T409, T410, T413, T414, T415 y T419.

## Cómo usar este listado

- Las tareas siguen las fases del plan (§9). **Al terminar cada fase se detiene el trabajo y se espera autorización** antes de pasar a la siguiente.
- `[P]` = puede hacerse en paralelo con otras tareas `[P]` de la misma fase (archivos distintos, sin dependencia).
- `Rf-N` / `D-N` / `§N` referencian la spec y el plan.
- Cada fase cierra con: revisión del diff (sin sobreingeniería ni código duplicado), verificación indicada y reporte de lo pendiente. **No se hace commit**: lo hace el usuario.
- Reglas transversales: variables en inglés, enums en lugar de literales (también en tests), `use` al inicio en PHP, factories en tests, sin `DB::transaction()`, sin `env()` fuera de `config/`, sin migraciones.
- La Fase 0 se confirma antes de escribir código.

---

## Fase 0 — Decisiones pendientes (plan §11)

- [ ] **T000** Confirmar con el responsable el riesgo 2: un Admin con una sola sucursal activa. Rf-10 pide preseleccionarla y también que "todas" incluya las desactivadas; el plan preselecciona solo a no Admin.
- [ ] **T001** Confirmar que no se modifica el texto de la constitución §2 (no menciona `SuperAdminMiddleware`).

---

## Fase 1 — Enums PHP, scope y cálculo puro

**Verificación:** `WeekdaySalesCalcTest` (plan §8.1) + tests existentes `tests/Admin/StatisticsTest.php`, `tests/Orders/OrderReturnNetSalesTest.php`, `tests/Security/BranchStatisticsTest.php`.

- [ ] **T101** [P] Crear `app/Enums/WeekdayEnum.php` (backed int, ISO 1 = lunes … 7 = domingo).
- [ ] **T102** [P] Crear `app/Enums/WeekdayStatusEnum.php`: `active`, `no_movement`, `excluded`.
- [ ] **T103** [P] Crear `app/Enums/WeekdayComparisonEnum.php`: `slowest_found`, `no_difference`, `not_enough_data`.
- [ ] **T104** Modificar `app/Models/OrderModel.php`: añadir scope `notFullyRefunded()` y hacer que `averageTicket()` lo use (Rf-11, D5). Primero revisar la condición actual de `averageTicket()` para moverla sin cambiar su comportamiento.
- [ ] **T105** Crear `app/Services/WeekdaySalesCalc.php` con funciones puras, sin BD ni request (D6):
  - `effectiveEnd(to, today)`: menor entre `to` y ayer (Rf-3).
  - `groupByWeekday(dailyCounts)`: por día ISO, `total` y `days_with_movement`.
  - `resolveSlowest(averages)`: usa promedios sin redondear; `not_enough_data` con menos de 2, `no_difference` si mínimo == máximo, `slowest_found` con los empatados (Rf-4).
  - `buildCells(grouped, selected)`: 7 celdas con estado; `excluded` y `no_movement` con `total_sales = 0`, `days_with_movement = 0`, `average = null`; promedio activo redondeado a 1 decimal.
- [ ] **T106** Crear `tests/System/WeekdaySalesCalcTest.php` con los 10 tests del plan §8.1:
  - `effective_end_excludes_today_and_future`
  - `groups_only_dates_with_sales`
  - `average_uses_days_with_movement` (50 en 5 lunes → 10.0)
  - `marks_single_slowest_day`
  - `marks_all_tied_days_when_another_is_higher`
  - `ties_use_unrounded_values`
  - `reports_no_difference_when_all_equal`
  - `reports_not_enough_data_with_less_than_two_days`
  - `excluded_days_do_not_compete`
  - `returns_seven_cells_with_status`
- [ ] **T107** Ejecutar `php artisan test` (suite existente + nuevo test) y confirmar que los tests de estadísticas siguen pasando tras T104.
- [ ] **T108** Revisión del diff de la fase y reporte. **⏸ Esperar autorización.**

---

## Fase 2 — Service, FormRequest, endpoint del cliente, factory y tests

**Verificación:** `SalesByWeekdayTest` (§8.2) y `SalesByWeekdayAuthorizationTest` (§8.3).

- [ ] **T201** [P] Crear `app/Http/Requests/SalesByWeekdayRequest.php`: `from` y `to` obligatorios (`Y-m-d`, fecha real), `to >= from`, rango máximo 366 días contando ambos extremos, `weekdays` array opcional, sin vacíos, sin repetidos, valores del `WeekdayEnum`; `branch_id` opcional (Rf-8, Rf-9). Si se usa `exists:`, filtrar por `tenant_id`.
- [ ] **T202** [P] Crear `database/factories/OrderReturnModelFactory.php` (el modelo ya usa `HasFactory`); necesario para los tests de reembolso total y parcial.
- [ ] **T203** Crear `app/Services/SalesByWeekdayService.php` (plan §5.1):
  - Órdenes sin `TenantScope` (conservando `SoftDeletes`) con `tenant_id` explícito (D7).
  - Estatus `Closed` (enum), scope `notFullyRefunded`, `created_at` entre inicio del día de `from` y fin del día de `fin`, sin conversión a UTC.
  - Filtro de sucursal por `caja.branch_id`; lista vacía = ningún resultado; `null` = todo.
  - Agrupar por `DATE(created_at)` y contar; delegar a `WeekdaySalesCalc`.
  - Si `from > fin`, devolver agrupación vacía.
- [ ] **T204** Modificar `app/Http/Controllers/Admin/StatisticsController.php`: acción `salesByWeekday` con la resolución de sucursales del plan §5.2 (cliente): 403 si `branch_id` en negocio sin `multi_branch` o sin `canAccessBranch`; no Admin con multi-sucursal → `authorizedBranchIds()`; resto → `null`. Responder con `Response::success()`. Controller delgado.
- [ ] **T205** Modificar `routes/modules/system.php`: `GET /admin/system/statistics/sales-by-weekday` dentro del grupo `permission:viewStatistics`.
- [ ] **T206** Crear `tests/System/SalesByWeekdayTest.php` (plan §8.2), con factories, enums, fechas fijas (junio de 2025: lunes 2, 9, 16, 23, 30) y `Carbon::setTestNow`:
  - `counts_only_closed_orders` (data provider con los demás `OrderStatusEnum`)
  - `ignores_soft_deleted_orders`
  - `counts_partially_refunded_and_zero_total_orders`
  - `excludes_fully_refunded_orders`
  - `uses_creation_date_when_closed_another_day`
  - `late_night_sale_stays_on_its_day` (lunes 23:59)
  - `excludes_today`
  - `includes_both_ends_of_range`, `single_date_range`
  - `rejects_invalid_periods` (invertido, 367 días, faltante, 2025-02-30, formato)
  - `accepts_366_days`
  - `rejects_invalid_weekdays` (vacío, fuera de rango, repetido)
  - `filters_by_branch`
  - `all_branches_for_admin_includes_inactive_and_unassigned`
  - `all_branches_for_non_admin_only_authorized`
  - `sales_count_matches_average_ticket`
- [ ] **T207** Crear `tests/Security/SalesByWeekdayAuthorizationTest.php` (plan §8.3):
  - `requires_authentication`
  - `role_with_view_statistics_can_access`
  - `role_without_view_statistics_is_denied`
  - `expired_subscription_is_denied`
  - `never_includes_other_tenant_sales`
  - `denies_unauthorized_foreign_or_disabled_feature_branch`
- [ ] **T208** Verificar la ruta: `php artisan route:list --path=sales` y revisar que declare su nivel de acceso (skill `seguridad-endpoints`).
- [ ] **T209** Ejecutar `php artisan test` en MySQL y `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`.
- [ ] **T210** Revisión del diff y reporte. **⏸ Esperar autorización.**

---

## Fase 3 — Endpoints de SuperAdmin

**Verificación:** `TenantSalesAnalysisTest` (§8.4) y suite completa en ambos motores.

- [ ] **T301** Crear `app/Http/Controllers/SuperAdmin/TenantSalesAnalysisController.php`:
  - `tenants`: devuelve `id`, `business_name`, `activo`, `multi_branch_enabled` de todos los negocios no eliminados (D8).
  - `show`: análisis de un tenant; 404 si está eliminado; con `branch_id`, 403 si el negocio no tiene `multi_branch` o la sucursal no es de ese tenant (plan §5.2, SuperAdmin). Reutiliza `SalesByWeekdayRequest` y `SalesByWeekdayService`, sin duplicar lógica.
- [ ] **T302** Modificar `routes/modules/superadmin.php`: `GET /super-admin/sales-analysis/tenants` y `GET /super-admin/tenant/{tenant}/sales-by-weekday`, dentro del grupo con `SuperAdminMiddleware`.
- [ ] **T303** Crear `tests/SuperAdmin/TenantSalesAnalysisTest.php` (plan §8.4), con datos de al menos dos negocios:
  - `returns_only_selected_tenant_sales`
  - `ignores_soft_deleted_orders`
  - `allows_inactive_and_expired_tenants`
  - `returns_404_for_deleted_tenant`
  - `denies_non_super_admin` (ambos endpoints)
  - `denies_branch_of_another_tenant_or_without_feature`
  - `lists_all_non_deleted_tenants`
- [ ] **T304** Ejecutar la suite completa en MySQL y SQLite.
- [ ] **T305** Revisión del diff (verificar que no hay lógica duplicada entre controllers) y reporte. **⏸ Esperar autorización.**

---

## Fase 4 — Base de frontend y componente reutilizable

**Verificación:** `npx tsc --noEmit` y `pnpm lint`. Rutas bajo `resources/js/`.

### Enums, modelos y utils

- [ ] **T401** [P] Crear `enums/WeekdayEnum.ts` (espejo 1:1 del PHP) con etiquetas en español.
- [ ] **T402** [P] Crear `enums/WeekdayStatusEnum.ts` y `enums/WeekdayComparisonEnum.ts` (espejos 1:1).
- [ ] **T403** [P] Crear `enums/SalesPeriodTypeEnum.ts`: `month`, `year`, `range` (solo frontend).
- [ ] **T404** [P] Crear `models/ISalesByWeekday.ts`: filtros, respuesta, celda y opción de negocio.
- [ ] **T405** [P] Crear `utils/salesByWeekday.ts`: `resolvePeriodRange`, `toggleWeekday` (nunca queda vacía), `getHeatLevel` (1–5, `limitar(techo(average / max * 5), 1, 5)`), `getMaxAverage`, `hasMovement`, `formatAverage` (siempre un decimal). Reutilizar `localDateString`, `parseDateLocal`, `currentMonthString` de `utils/dateUtils.ts`.
- [ ] **T406** [P] Crear `utils/salesPeriodSchema.ts`: schema Yup del rango (orden y máximo 366 días).
- [ ] **T407** Modificar `enums/ApiRoutesEnum.ts`: añadir `SuperAdminSalesAnalysis` (la ruta del cliente reutiliza `Statistics`).
- [ ] **T408** Crear `services/useSalesByWeekdayService.ts`: queries de cliente, SuperAdmin y opciones de negocios. Sin `keepPreviousData` (D11); sin consulta mientras el rango sea inválido o no haya negocio elegido. Nada de axios directo fuera de `services/`.

### Componente `components/salesByWeekday/`

- [ ] **T409** Crear `useSalesWeekdayFilters.ts`: estado de filtros con Formik + Yup y parámetros de consulta, común a ambos paneles. Abre en el mes en curso y con los 7 días seleccionados.
- [ ] **T410** [P] Crear `filters/SelectSalesPeriodType.tsx` (wrapper de `Select`).
- [ ] **T411** [P] Crear `filters/SelectAnalysisYear.tsx` (wrapper de `Select`; año actual y 4 anteriores, igual que `MonthPicker`).
- [ ] **T412** [P] Crear `filters/SelectSalesBranch.tsx` (wrapper de `Select` con sucursales por props, D9).
- [ ] **T413** [P] Crear `filters/WeekdayToggles.tsx` (botones de días con `aria-pressed`).
- [ ] **T414** Crear `filters/PeriodFilter.tsx`: tipo de periodo y su control (`MonthPicker` existente, año, o dos `Input` de fecha de `components/ui/form/input`), con error de Yup bajo el campo y `noValidate` en el `<form>`.
- [ ] **T415** [P] Crear `heatmap/WeekdayCell.tsx`: una celda por estado según plan §6.2 (mapa estático de clases por nivel, sin concatenar nombres ni `style={{}}`; iconos `TrendingDown` y `EyeOff` de `lucide-react`; texto "Sin movimiento", "Excluido", "Menor venta").
- [ ] **T416** [P] Crear `heatmap/SlowestDaySummary.tsx`: día(s) con menos venta, "Sin diferencia entre los días" o "Se necesitan al menos dos días con movimiento para comparar".
- [ ] **T417** Crear `heatmap/WeekdayHeatmap.tsx`: cuadrícula `grid-cols-2 sm:grid-cols-4 lg:grid-cols-7` en un solo árbol (sin duplicar con `hidden`/`lg:hidden`) y leyenda "Menos ▢▢▢▢▢ Más".
- [ ] **T418** [P] Crear `SalesAnalysisState.tsx`: carga, vacío (reemplaza el mapa, conserva filtros) y error con "Reintentar". Tratar `isPaused` como error (D12).
- [ ] **T419** Crear `SalesWeekdayAnalysis.tsx`: compone filtros, resultado y estados; recibe datos y opciones solo por props, sin depender de sesión ni rutas (Rf-11). Layout responsivo hasta 360 px.
- [ ] **T420** Ejecutar `npx tsc --noEmit` y `pnpm lint`; corregir errores e interfaces afectadas.
- [ ] **T421** Revisión del diff (sin sobreingeniería ni duplicados) y reporte. **⏸ Esperar autorización.**

---

## Fase 5 — Sección en Estadísticas del cliente

**Verificación:** `tsc`, `lint` y lista manual §8.5 (cliente).

- [ ] **T501** Crear `pages/Statistics/partials/SalesByWeekdaySection/useSalesByWeekdaySection.ts`: sucursales autorizadas (`useBranchList`), feature `multi_branch_enabled` (vía `useAxios()`), rol y query. Preselecciona la sucursal única solo para usuarios no Admin (según T000).
- [ ] **T502** Crear `pages/Statistics/partials/SalesByWeekdaySection/SalesByWeekdaySection.tsx`: conecta el componente con el panel del cliente; oculta el filtro de sucursal si el negocio no tiene sucursales activas.
- [ ] **T503** Modificar `pages/Statistics/StatisticsPage.tsx`: montar la sección **fuera** de la condición de carga/vacío de más vendidos (Rf-12).
- [ ] **T504** Ejecutar `npx tsc --noEmit` y `pnpm lint`.
- [ ] **T505** Verificación manual (apoyarse en el skill `run` si hace falta levantar la app):
  - [ ] Abre en el mes en curso; el día 1 aparece el estado vacío.
  - [ ] Mes, año, rango y fecha única actualizan el mapa.
  - [ ] Rango invertido o mayor a 366 días muestra error sin consultar.
  - [ ] No se puede quitar el último día.
  - [ ] Excluidas y sin movimiento se distinguen sin depender del color.
  - [ ] A 360 px no hay desbordamiento horizontal.
  - [ ] Con una sola sucursal aparece seleccionada; sin la función, no hay filtro.
  - [ ] La sección aparece aunque no haya productos más vendidos.
  - [ ] Sin red aparece error con reintento.
  - [ ] Revisado en restaurante, venta por peso y retail.
- [ ] **T506** Revisión del diff y reporte. **⏸ Esperar autorización.**

---

## Fase 6 — Página, ruta y menú de SuperAdmin

**Verificación:** `tsc`, `lint` y lista manual §8.5 (SuperAdmin).

- [ ] **T601** [P] Modificar `enums/RoutesEnum.ts`: `SuperAdminRoutes.SalesAnalysis = "/admin/sales-analysis"`.
- [ ] **T602** [P] Crear `pages/SuperAdmin/SalesAnalysis/partials/SelectAnalysisTenant.tsx`: wrapper de `Select` de negocios; marca los desactivados.
- [ ] **T603** Crear `pages/SuperAdmin/SalesAnalysis/useSalesAnalysisPage.ts`: negocio elegido, sus sucursales (`useListTenantBranches`) y query; al cambiar de negocio reinicia la sucursal y descarta resultados (Rf-13).
- [ ] **T604** Crear `pages/SuperAdmin/SalesAnalysis/SalesAnalysisPage.tsx`: selector de negocio + componente; sin negocio muestra "Elige un negocio" y no consulta.
- [ ] **T605** Modificar `router/modules/superadmin.routes.tsx`: ruta lazy protegida con `SuperAdminRoute`.
- [ ] **T606** Modificar `layouts/SuperAdminSidebar/SuperAdminSidebarNav.tsx`: entrada "Análisis de ventas".
- [ ] **T607** Ejecutar `npx tsc --noEmit` y `pnpm lint`.
- [ ] **T608** Verificación manual:
  - [ ] Sin negocio seleccionado no hay petición y se pide elegir uno.
  - [ ] Cambiar de negocio reinicia la sucursal y no muestra datos del anterior.
  - [ ] Negocios desactivados o vencidos se pueden consultar; los eliminados no aparecen.
  - [ ] Un usuario que no es SuperAdmin no accede a la ruta.
- [ ] **T609** Revisión del diff y reporte. **⏸ Esperar autorización.**

---

## Fase 7 — Revisión 1: análisis de ventas en el detalle del tenant

**Verificación:** `TenantSalesAnalysisTest` (§8.4), suite en ambos motores, `tsc`, `lint` y lista manual §8.5 (detalle del tenant). Decisiones: carga al abrir el detalle, sección después de "Actividad", se elimina el endpoint de opciones de negocios.

### Backend

- [ ] **T701** Modificar `TenantSalesAnalysisController`: eliminar `tenants()`. Modificar `routes/modules/superadmin.php`: eliminar `GET /super-admin/sales-analysis/tenants` (queda `GET /super-admin/tenant/{tenant}/sales-by-weekday`).
- [ ] **T702** Modificar `tests/SuperAdmin/TenantSalesAnalysisTest.php`: eliminar `lists_all_non_deleted_tenants`; `denies_non_super_admin` cubre solo el endpoint del tenant.

### Frontend (`resources/js/`)

- [ ] **T703** Modificar `components/salesByWeekday/SalesWeekdayAnalysis.tsx`: el bloque de filtros pasa de `<form noValidate>` a `<div>` (irá dentro del formulario de edición del tenant). Modificar `filters/PeriodFilter.tsx`: las dos `Input` de fecha ignoran Enter con `onKeyDown`.
- [ ] **T704** Crear `components/SuperAdmin/Tenants/TenantSalesAnalysisSection/useTenantSalesAnalysisSection.ts`: `useSalesWeekdayFilters`, `useSuperAdminSalesByWeekday(tenantId, params)` y `useListTenantBranches` solo con `multiBranchEnabled`.
- [ ] **T705** Crear `components/SuperAdmin/Tenants/TenantSalesAnalysisSection/TenantSalesAnalysisSection.tsx`: props `tenantId` y `multiBranchEnabled`; monta `SalesWeekdayAnalysis` con `allowAllBranches`.
- [ ] **T706** Modificar `pages/SuperAdmin/Tenants/partials/TenantFormNav.tsx`: entrada `analisis-ventas` ("Análisis de ventas", icono `ChartColumn`) en `EDIT_SECTIONS`, después de "Actividad".
- [ ] **T707** Modificar `pages/SuperAdmin/Tenants/TenantFormPage.tsx`: montar `<div id="analisis-ventas">` después de `actividad`, solo con `isEdit && tenantId`.
- [ ] **T708** Eliminar `pages/SuperAdmin/SalesAnalysis/` (3 archivos), `SuperAdminRoutes.SalesAnalysis`, la ruta lazy en `superadmin.routes.tsx`, la entrada y el import `ChartColumn` de `SuperAdminSidebarNav.tsx`, `ApiRoutes.SuperAdminSalesAnalysis`, `useSalesAnalysisTenants` e `ISalesAnalysisTenant`.
- [ ] **T709** Ejecutar `npx tsc --noEmit` y `pnpm lint`; buscar restos con `grep -rn "SalesAnalysis\|sales-analysis"` (solo debe quedar `TenantSalesAnalysis*`).

### Verificación

- [ ] **T710** Ejecutar `php artisan test` en MySQL y `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`.
- [ ] **T711** Verificación manual en el detalle del tenant:
  - [ ] La sección aparece solo al editar (no al crear) y la entrada del menú lateral lleva a ella.
  - [ ] Abre con el mes en curso y consulta solo ese negocio.
  - [ ] Enter en un campo de fecha no envía el formulario del negocio.
  - [ ] Un negocio desactivado o vencido se consulta; las sucursales aparecen solo con `multi_branch_enabled`.
  - [ ] `/admin/sales-analysis` ya no existe y el menú de SuperAdmin no la muestra.
- [ ] **T712** Revisión del diff (sin sobreingeniería ni duplicados) y reporte. **⏸ Esperar autorización.**

---

## Fase 8 — Revisión 2: sin selección de días ni rango de fechas

**Verificación:** `WeekdaySalesCalcTest`, `SalesByWeekdayTest`, `SalesByWeekdayAuthorizationTest`, `TenantSalesAnalysisTest`, suite en ambos motores, `tsc`, `lint` y lista manual §8.5. Decisiones: periodo solo Mes | Año, la sucursal se conserva y la gráfica muestra siempre los siete días con el de menor venta resaltado.

### Backend

- [ ] **T801** `app/Enums/WeekdayStatusEnum.php`: eliminar `EXCLUDED`. `WeekdaySalesCalc::buildCells(grouped)`: quitar el parámetro de días elegidos y la rama `excluded`.
- [ ] **T802** `SalesByWeekdayService::analyze`: quitar el parámetro `weekdays`. `SalesByWeekdayRequest`: quitar las reglas de `weekdays` y el método `weekdays()`. `StatisticsController::salesByWeekday` y `TenantSalesAnalysisController::show`: dejar de pasar `weekdays`.
- [ ] **T803** Tests: ajustar `WeekdaySalesCalcTest` a la nueva firma y eliminar `excluded_days_do_not_compete`; ajustar `returns_seven_cells_with_status` (sin celda excluida). En `SalesByWeekdayTest` eliminar `rejects_invalid_weekdays`. Conservar los tests de rango y periodo.
- [ ] **T804** Ejecutar `php artisan test` en MySQL y `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`.

### Frontend (`resources/js/`)

- [ ] **T805** Eliminar `components/salesByWeekday/filters/WeekdayToggles.tsx`, `utils/salesPeriodSchema.ts` y `toggleWeekday` (`utils/salesByWeekday.ts`).
- [ ] **T806** Enums y modelos: quitar `Excluded` de `WeekdayStatusEnum.ts`, `Range` de `SalesPeriodTypeEnum.ts`, y `weekdays` (valores y parámetros) y `from`/`to` (valores del formulario) de `models/ISalesByWeekday.ts`. `resolvePeriodRange` resuelve solo mes y año.
- [ ] **T807** `useSalesWeekdayFilters.ts`: sin `validationSchema` ni `weekdays`; `params` nunca es nulo. Ajustar los servicios si el tipo de `params` deja de aceptar `null`.
- [ ] **T808** `PeriodFilter.tsx`: quitar los dos `Input` de fecha y `ignoreEnter`. `SelectSalesPeriodType.tsx`: quitar "Rango de fechas".
- [ ] **T809** `WeekdayCell.tsx`: quitar la rama de celda excluida (`EyeOff`). `SalesWeekdayAnalysis.tsx`: quitar `WeekdayToggles`.
- [ ] **T810** Ejecutar `npx tsc --noEmit` y `pnpm lint`; buscar restos con `grep -rn "weekdays\|Excluded\|Range\|WeekdayToggles\|salesPeriodSchema"` en `resources/js`.
- [ ] **T811** Verificación manual (cliente y detalle del tenant):
  - [ ] El selector de periodo solo ofrece Mes y Año; no hay rango de fechas ni botones de días.
  - [ ] Los siete días aparecen siempre, con el de menor venta resaltado y su resumen.
  - [ ] Mes y año actualizan el mapa; la sucursal sigue funcionando.
- [ ] **T812** Revisión del diff (sin sobreingeniería ni duplicados) y reporte. **⏸ Esperar autorización.**

---

## Cierre

- [ ] **T901** Ejecutar la verificación final: `php artisan test`, `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`, `npx tsc --noEmit`, `pnpm lint`.
- [ ] **T902** Revisión final anti-duplicación (una regla de venta, un service, un componente) y anti-sobreingeniería sobre todo el diff.
- [ ] **T903** Proponer (sin aplicar) añadir a `CLAUDE.md` los endpoints nuevos (plan §11.5); ya no hay ruta de página en SuperAdmin.
- [ ] **T904** Informar los archivos pendientes de commit (el commit lo hace el usuario).

---

## Dependencias entre fases

```
Fase 0 ─▶ Fase 1 ─▶ Fase 2 ─▶ Fase 3
                        │         │
                        ▼         ▼
                     Fase 4 ─▶ Fase 5 ─▶ Fase 6 ─▶ Fase 7 (Revisión 1) ─▶ Fase 8 (Revisión 2)
```

La Fase 4 solo necesita el contrato de la API (plan §3), pero se mantiene el orden del plan porque cada fase requiere autorización.

## Trazabilidad de requisitos

| Requisito | Tareas |
|---|---|
| Rf-1, Rf-2 | T104, T203, T206 |
| Rf-3, Rf-4 | T105, T106 |
| Rf-5, Rf-6 | T415–T419, T505 |
| Rf-7 | T409, T414, T203, T206 |
| Rf-8 | T201, T206, T406 |
| Rf-9 | T201, T405, T413 (retirado en la Fase 8: T801–T809) |
| Rf-10 | T204, T206, T207, T301, T412, T501 |
| Rf-11 | T104, T203, T419 |
| Rf-12 | T205, T207, T503 |
| Rf-13 | T301–T303, T601–T606 (reemplazadas por T701–T711) |
| Rf-14 | T418, T505 |
