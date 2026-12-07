# Plan 001 — Análisis de ventas por día de la semana

**Spec:** [spec.md](spec.md) · **Estado:** fases 1 a 7 implementadas; **Revisión 2** (§13) pendiente de autorización. Cada fase requiere autorización antes de pasar a la siguiente.

> **Revisión 1:** el análisis de SuperAdmin deja de ser una página propia ("Análisis de ventas") y pasa a ser una sección del detalle del tenant (`TenantFormPage`, edición). > **Revisión 2:** se quitan la selección de días de la semana y el rango libre de fechas; el periodo es solo mes o año y la gráfica muestra siempre los siete días. Lo que cambia respecto a lo implementado está en §13.

Este documento describe el diseño final; lo que hay que deshacer de lo ya implementado está en §12 y §13.

## 1. Resumen

El backend agrupa las ventas por fecha, calcula promedios por día de la semana sobre los días con movimiento y decide cuál vende menos. Un componente presentacional pinta siete celdas y se usa en Estadísticas del cliente y en una sección nueva del detalle del tenant en SuperAdmin.

No requiere migraciones, permisos nuevos ni dependencias nuevas.

## 2. Archivos y responsabilidades

### 2.1 Backend

| Archivo | Acción | Responsabilidad |
|---|---|---|
| `app/Enums/WeekdayEnum.php` | crear | Días ISO (1 = lunes … 7 = domingo). |
| `app/Enums/WeekdayStatusEnum.php` | crear | Estado de celda: `active`, `no_movement`. |
| `app/Enums/WeekdayComparisonEnum.php` | crear | Resultado: `slowest_found`, `no_difference`, `not_enough_data`. |
| `app/Models/OrderModel.php` | modificar | Nuevo scope `notFullyRefunded()`; `averageTicket()` pasa a usarlo. Regla de venta en un único lugar (Rf-11). |
| `app/Services/WeekdaySalesCalc.php` | crear | Funciones puras del cálculo, sin base de datos ni request. |
| `app/Services/SalesByWeekdayService.php` | crear | Consulta las ventas por fecha para un tenant, periodo y sucursales, y delega el cálculo. |
| `app/Http/Requests/SalesByWeekdayRequest.php` | crear | Valida `from`, `to` y `branch_id` (Rf-8). Compartido por ambos paneles. |
| `app/Http/Controllers/Admin/StatisticsController.php` | modificar | Acción `salesByWeekday`: resuelve las sucursales permitidas y responde. |
| `app/Http/Controllers/SuperAdmin/TenantSalesAnalysisController.php` | crear | `show`: análisis de un tenant, validando su sucursal. |
| `routes/modules/system.php` | modificar | `GET /admin/system/statistics/sales-by-weekday`, dentro del grupo `permission:viewStatistics`. |
| `routes/modules/superadmin.php` | modificar | `GET /super-admin/tenant/{tenant}/sales-by-weekday`, dentro de `tenant/{tenant}`. |

### 2.2 Frontend

| Archivo (`resources/js/`) | Acción | Responsabilidad |
|---|---|---|
| `enums/WeekdayEnum.ts` | crear | Espejo del enum PHP y etiquetas en español. |
| `enums/WeekdayStatusEnum.ts`, `enums/WeekdayComparisonEnum.ts` | crear | Espejos 1:1. |
| `enums/SalesPeriodTypeEnum.ts` | crear | `month`, `year`. Solo existe en frontend. |
| `models/ISalesByWeekday.ts` | crear | Tipos de filtros, respuesta y celda. |
| `utils/salesByWeekday.ts` | crear | Funciones puras de periodo, selección de días y color. |
| `services/useSalesByWeekdayService.ts` | crear | Queries: cliente y SuperAdmin. Las rutas reutilizan `ApiRoutes.Statistics` y `ApiRoutes.SuperAdminTenant`. |
| `components/salesByWeekday/SalesWeekdayAnalysis.tsx` | crear | Componente reutilizable: compone filtros, resultado y estados. Solo props. Su bloque de filtros es un `<div>`, no un `<form>`: en el detalle del tenant va dentro del formulario de edición y no puede haber formularios anidados. |
| `components/salesByWeekday/useSalesWeekdayFilters.ts` | crear | Estado de filtros (Formik, sin schema: mes, año y sucursal) y parámetros de consulta, común a ambos paneles. |
| `components/salesByWeekday/SalesAnalysisState.tsx` | crear | Carga, vacío, error con reintento. |
| `components/salesByWeekday/filters/PeriodFilter.tsx` | crear | Tipo de periodo (mes o año) y su control: `MonthPicker` (existente) o `SelectAnalysisYear`. |
| `components/salesByWeekday/filters/SelectSalesPeriodType.tsx` | crear | Wrapper de `Select`. |
| `components/salesByWeekday/filters/SelectAnalysisYear.tsx` | crear | Wrapper de `Select`: año actual y 4 anteriores, igual que `MonthPicker`. |
| `components/salesByWeekday/filters/SelectSalesBranch.tsx` | crear | Wrapper de `Select` con sucursales recibidas por props. |
| `components/salesByWeekday/heatmap/WeekdayHeatmap.tsx` | crear | Cuadrícula y leyenda. |
| `components/salesByWeekday/heatmap/WeekdayCell.tsx` | crear | Una celda según su estado. |
| `components/salesByWeekday/heatmap/SlowestDaySummary.tsx` | crear | Texto del día con menos venta, empate o falta de datos. |
| `pages/Statistics/partials/SalesByWeekdaySection/SalesByWeekdaySection.tsx` | crear | Conecta el componente con el panel del cliente. |
| `pages/Statistics/partials/SalesByWeekdaySection/useSalesByWeekdaySection.ts` | crear | Sucursales autorizadas, feature multi-sucursal, rol y query. |
| `pages/Statistics/StatisticsPage.tsx` | modificar | Monta la sección fuera de la condición de carga y vacío de más vendidos (Rf-12). |
| `components/SuperAdmin/Tenants/TenantSalesAnalysisSection/TenantSalesAnalysisSection.tsx` | crear | Sección del detalle del tenant: recibe `tenantId` y `multiBranchEnabled` y monta `SalesWeekdayAnalysis`. Mismo patrón que `TenantBranchesSection`. |
| `components/SuperAdmin/Tenants/TenantSalesAnalysisSection/useTenantSalesAnalysisSection.ts` | crear | Filtros (`useSalesWeekdayFilters`), consulta del tenant (`useSuperAdminSalesByWeekday`) y sus sucursales (`useListTenantBranches`, solo con `multiBranchEnabled`). |
| `pages/SuperAdmin/Tenants/TenantFormPage.tsx` | modificar | Monta `<div id="analisis-ventas">` después de `actividad`, solo con `isEdit && tenantId`, pasando `multiBranchEnabled` de `tenantDetail`. |
| `pages/SuperAdmin/Tenants/partials/TenantFormNav.tsx` | modificar | Entrada "Análisis de ventas" (icono `ChartColumn`) en `EDIT_SECTIONS`, después de "Actividad". |

> `CLAUDE.md` menciona `admin.routes.tsx`, pero las rutas del cliente están en `router/routes.tsx`. `/statistics` ya existe y no cambia.

### 2.3 Tests y datos de prueba

| Archivo | Acción |
|---|---|
| `tests/System/WeekdaySalesCalcTest.php` | crear |
| `tests/System/SalesByWeekdayTest.php` | crear |
| `tests/Security/SalesByWeekdayAuthorizationTest.php` | crear |
| `tests/SuperAdmin/TenantSalesAnalysisTest.php` | crear |
| `database/factories/OrderReturnModelFactory.php` | crear (el modelo ya usa `HasFactory`) |

## 3. Contrato de la API

Parámetros: `from`, `to` (`Y-m-d`, obligatorios; la interfaz envía el primer y último día de un mes o de un año) y `branch_id` (opcional).

```json
{
  "comparison": "slowest_found",
  "days": [
    { "weekday": 1, "status": "active", "total_sales": 50, "days_with_movement": 5, "average": 10.0, "is_slowest": false },
    { "weekday": 7, "status": "no_movement", "total_sales": 0, "days_with_movement": 0, "average": null, "is_slowest": false }
  ]
}
```

`days` trae siempre 7 elementos, de lunes a domingo. La respuesta usa `Response::success()`.

`GET /super-admin/tenant/{tenant}/sales-by-weekday` recibe los mismos parámetros y devuelve la misma respuesta. Un negocio eliminado responde 404 (binding de `{tenant}`).

## 4. Funciones puras

### 4.1 Backend — `WeekdaySalesCalc`

| Función | Entrada → salida |
|---|---|
| `effectiveEnd(to, today)` | Menor entre `to` y ayer (Rf-3). |
| `groupByWeekday(dailyCounts)` | `{fecha: ventas}` → por día ISO: `total` y `days_with_movement`. |
| `resolveSlowest(averages)` | Promedios sin redondear de los días comparables → resultado y días empatados (Rf-4). |
| `buildCells(grouped)` | Agrupado → 7 celdas y `comparison`. |

### 4.2 Frontend — `utils/salesByWeekday.ts`

| Función | Entrada → salida |
|---|---|
| `resolvePeriodRange(values)` | Mes o año → `{from, to}` (primer y último día). |
| `getHeatLevel(average, max)` | Nivel 1 a 5. |
| `getMaxAverage(days)` | Mayor promedio entre celdas activas. |
| `hasMovement(days)` | Si existe alguna celda activa (Rf-14). |

Se reutilizan `localDateString` y `currentMonthString` de `utils/dateUtils.ts`.

## 5. Algoritmo del mapa

### 5.1 Backend

```
FUNCIÓN analyze(tenantId, from, to, sucursales):
    fin = effectiveEnd(to, hoy)                  // excluye el día en curso y futuros

    SI from > fin:
        porFecha = vacío
    SI NO:
        consulta = órdenes SIN el scope de tenant (se conserva el borrado lógico)
                   DONDE tenant_id = tenantId
                     Y estatus = CLOSED
                     Y notFullyRefunded
                     Y created_at ENTRE inicioDelDía(from) Y finDelDía(fin)   // sin UTC
        SI sucursales != null:                   // lista vacía = ningún resultado
            consulta = consulta DONDE su caja.branch_id EN sucursales
        porFecha = consulta AGRUPADA POR DATE(created_at) → CONTAR     // máx. 366 filas

    RETORNAR buildCells(groupByWeekday(porFecha))

FUNCIÓN groupByWeekday(porFecha):
    grupo[1..7] = {total: 0, dias: 0}
    PARA CADA (fecha, ventas) EN porFecha:       // solo existen fechas con ventas
        d = díaISO(fecha)
        grupo[d].total += ventas
        grupo[d].dias  += 1
    RETORNAR grupo

FUNCIÓN buildCells(grupo):
    promedios = {}
    PARA d DE 1 A 7:
        SI grupo[d].dias == 0:         celda[d] = no_movement
        SINO:
            celda[d] = active
            promedios[d] = grupo[d].total / grupo[d].dias

    (comparacion, lentos) = resolveSlowest(promedios)
    PARA CADA celda activa: average = redondear(promedios[d], 1); is_slowest = d EN lentos
    RETORNAR (comparacion, celdas)

FUNCIÓN resolveSlowest(promedios):
    SI cantidad(promedios) < 2:            RETORNAR (not_enough_data, [])
    SI mínimo(promedios) == máximo(promedios): RETORNAR (no_difference, [])
    RETORNAR (slowest_found, días cuyo promedio sin redondear == mínimo)
```

Las celdas `no_movement` llevan `total_sales = 0`, `days_with_movement = 0` y `average = null`.

### 5.2 Resolución de sucursales

```
CLIENTE:
    SI llega branch_id:
        SI el negocio no tiene multi_branch O no usuario.canAccessBranch(branch_id): 403
        sucursales = [branch_id]
    SINO SI el negocio tiene multi_branch Y el usuario no es Admin:
        sucursales = usuario.authorizedBranchIds()
    SINO:
        sucursales = null                        // todo, incluidas ventas sin sucursal

SUPERADMIN:
    SI llega branch_id:
        SI el negocio no tiene multi_branch O la sucursal no es de ese tenant: 403
        sucursales = [branch_id]
    SINO: sucursales = null
```

### 5.3 Color (frontend)

```
max = getMaxAverage(días)
PARA CADA celda activa:
    nivel = limitar(techo(average / max * 5), 1, 5)     // escala desde cero
```

## 6. Interfaz

### 6.1 Disposición

```
┌ Ventas por día de la semana ──────────────────────────────┐
│ Promedio de ventas por día con movimiento                 │
│ [Mes ▾] [Noviembre ▾] [2026 ▾]             [Sucursal ▾]   │
│ ↘ Menor venta: Martes · 4.2                               │
│ ┌────┬────┬────┬────┬────┬────┬────┐                      │
│ │Lun │Mar │Mié │Jue │Vie │Sáb │Dom │                      │
│ │10.0│ 4.2│ 7.5│ 8.0│15.3│20.1│ —  │                      │
│ │50 vtas│…                       │Sin mov.                 │
│ │5 días │…                                                 │
│ └────┴────┴────┴────┴────┴────┴────┘                      │
│ Menos ▢▢▢▢▢ Más                                           │
└───────────────────────────────────────────────────────────┘
```

Cuadrícula: `grid-cols-4` en móvil y `sm:grid-cols-7`, con `gap-1.5`. Un solo árbol, sin duplicar con `hidden`/`lg:hidden`. Los selectores van sin etiqueta visible (con `aria-label`), todos de 36 px de alto, en una sola fila que se ajusta si no cabe. La celda muestra el día abreviado (`<abbr title>` con el nombre completo), el promedio en 20 px y dos líneas de 11 px ("3 vtas", "2 días"); "Sin mov." también es `<abbr>` con "Sin movimiento" como título.

### 6.2 Estados de celda

| Estado | Estilo (Tailwind) | Texto |
|---|---|---|
| Activa, niveles 1–4 | `bg-amber-100` / `200` / `300` / `400`, texto `stone-900` | Día, promedio, ventas, días |
| Activa, nivel 5 | `bg-amber-700`, texto blanco | Igual |
| Con menos venta | Su nivel + `ring-2 ring-stone-900` | Añade icono `TrendingDown` y "Menor" (el texto completo está en el resumen) |
| Sin movimiento | `bg-white border border-dashed` | "—" y "Sin mov." |

Las clases van completas en un mapa estático por nivel; no se concatenan nombres ni se usa `style={{}}`.

### 6.3 Estados de la vista

| Condición | Se muestra |
|---|---|
| Cargando | Indicador de carga |
| Error o consulta en pausa por falta de red | Mensaje genérico y botón "Reintentar" |
| Sin celdas activas | Mensaje explicativo en lugar del mapa; filtros visibles |
| `no_difference` | Mapa y "Sin diferencia entre los días" |
| `not_enough_data` | Mapa y "Se necesitan al menos dos días con movimiento para comparar" |
| `slowest_found` | Mapa y día o días con menor promedio |

## 7. Decisiones técnicas

| # | Decisión | Justificación | Alternativa descartada |
|---|---|---|---|
| D1 | El backend calcula promedios, empates y estados | Lógica única para ambos paneles y comprobable con PHPUnit (constitución §5 y §9) | Calcular en TypeScript: el proyecto no tiene runner de pruebas de frontend |
| D2 | ~~Los días seleccionados viajan como parámetro~~ **Retirado (Revisión 2):** ya no hay selección de días | — | — |
| D3 | SQL agrupa por `DATE(created_at)`; el día de la semana se obtiene en PHP | Funciona igual en MySQL y SQLite; como máximo 366 filas | `DAYOFWEEK` / `strftime`: SQL distinto por motor |
| D4 | Usar `created_at` | Spec §5; coincide con el ticket promedio y aprovecha el índice `(tenant_id, estatus_pedido_id, created_at)` | `closed_at`: requiere índice nuevo y su histórico se rellenó con `updated_at` |
| D5 | Scope `notFullyRefunded()` compartido | Una sola definición de venta (§8) | Copiar la condición en el service |
| D6 | Cálculo puro separado de la consulta | Se prueba cada regla sin armar órdenes | Todo en un service |
| D7 | Filtro explícito por tenant quitando solo `TenantScope` | Aísla en SuperAdmin y conserva `SoftDeletes` | `withoutGlobalScopes()`: incluiría órdenes eliminadas. Enlazar `tenant_id` en el contenedor: filtro implícito |
| D8 | ~~Endpoint ligero de opciones de negocios~~ **Retirado (Revisión 1):** el negocio lo da el detalle abierto, no hace falta selector | — | — |
| D9 | `SelectSalesBranch` recibe opciones por props | `SelectBranch` consulta con la sesión del cliente (Rf-11) | Añadir un modo SuperAdmin a `SelectBranch`: su hook seguiría ejecutándose |
| D10 | Cuadrícula con Tailwind | Siete celdas no necesitan librería y permiten texto accesible | Recharts: no tiene mapa de calor directo |
| D11 | Sin `keepPreviousData` | Nunca se muestran resultados de otros filtros o de otro negocio (Rf-7, Rf-13) | Conservar el resultado anterior mientras carga |
| D12 | Tratar `isPaused` como error | Sin red, TanStack pausa la consulta y la carga no terminaría (Rf-14) | Cambiar `networkMode` en `useGET`: afecta toda la app |

## 8. Pruebas

Reglas: factories, enums en lugar de literales, fechas fijas (junio de 2025 tiene 5 lunes: 2, 9, 16, 23 y 30) y `Carbon::setTestNow` para "hoy".

### 8.1 `WeekdaySalesCalcTest` (funciones puras)

| Test | Verifica |
|---|---|
| `effective_end_excludes_today_and_future` | Rf-3, Rf-7 |
| `groups_only_dates_with_sales` | Rf-3 |
| `average_uses_days_with_movement` (50 en 5 lunes → 10.0) | Rf-3 |
| `marks_single_slowest_day` | Rf-4 |
| `marks_all_tied_days_when_another_is_higher` | Rf-4 |
| `ties_use_unrounded_values` | Rf-4 |
| `reports_no_difference_when_all_equal` | Rf-4 |
| `reports_not_enough_data_with_less_than_two_days` | Rf-4 |
| `returns_seven_cells_with_status` | Rf-5 |

### 8.2 `SalesByWeekdayTest` (endpoint del cliente)

| Test | Verifica |
|---|---|
| `counts_only_closed_orders` (data provider con los demás casos de `OrderStatusEnum`) | Rf-1 |
| `ignores_soft_deleted_orders` | Rf-1 |
| `counts_partially_refunded_and_zero_total_orders` | Rf-1 |
| `excludes_fully_refunded_orders` | Rf-1 |
| `uses_creation_date_when_closed_another_day` | Rf-1 |
| `late_night_sale_stays_on_its_day` (lunes 23:59) | Rf-2 |
| `excludes_today` | Rf-3 |
| `includes_both_ends_of_range` y `single_date_range` | Rf-7 |
| `rejects_invalid_periods` (invertido, 367 días, faltante, 2025-02-30, formato) | Rf-8 |
| `accepts_366_days` | Rf-8 |
| `filters_by_branch` | Rf-10 |
| `all_branches_for_admin_includes_inactive_and_unassigned` | Rf-10 |
| `all_branches_for_non_admin_only_authorized` | Rf-10 |
| `sales_count_matches_average_ticket` | Rf-11 |

Los tests existentes `tests/Admin/StatisticsTest.php`, `tests/Orders/OrderReturnNetSalesTest.php` y `tests/Security/BranchStatisticsTest.php` deben seguir pasando tras mover la regla al scope.

### 8.3 `SalesByWeekdayAuthorizationTest`

| Test | Verifica |
|---|---|
| `requires_authentication` | §2 |
| `role_with_view_statistics_can_access` | Rf-12 |
| `role_without_view_statistics_is_denied` (con otro permiso configurado) | Rf-12 |
| `expired_subscription_is_denied` | Rf-12 |
| `never_includes_other_tenant_sales` | Rf-12, §1 |
| `denies_unauthorized_foreign_or_disabled_feature_branch` | Rf-10 |

### 8.4 `TenantSalesAnalysisTest`

| Test | Verifica |
|---|---|
| `returns_only_selected_tenant_sales` (dos negocios con ventas) | Rf-13, §1 |
| `ignores_soft_deleted_orders` | D7 |
| `allows_inactive_and_expired_tenants` | Rf-13 |
| `returns_404_for_deleted_tenant` | Rf-13 |
| `denies_non_super_admin` | Rf-13 |
| `denies_branch_of_another_tenant_or_without_feature` | Rf-10 |

### 8.5 Frontend

No hay runner de pruebas. Verificación: `npx tsc --noEmit`, `pnpm lint` y revisión manual:

- [ ] Abre en el mes en curso; el día 1 aparece el estado vacío (Rf-7).
- [ ] Mes y año actualizan el mapa; no hay rango de fechas ni selección de días (Rf-7).
- [ ] Los siete días aparecen siempre, sin seleccionar nada (Rf-5, Rf-7).
- [ ] Las celdas sin movimiento y la de menor venta se distinguen sin depender del color (Rf-5, Rf-6).
- [ ] A 360 px no hay desbordamiento horizontal (Rf-6).
- [ ] Con una sola sucursal aparece seleccionada; sin la función, no hay filtro (Rf-10).
- [ ] La sección aparece aunque no haya productos más vendidos (Rf-12).
- [ ] Detalle del tenant: la sección aparece solo al editar (no al crear) y la entrada del menú lateral lleva a ella (Rf-13).
- [ ] Detalle del tenant: abre con el mes en curso y consulta solo ese negocio (Rf-13).
- [ ] Detalle del tenant: un negocio desactivado o vencido se consulta; las sucursales aparecen solo con `multi_branch_enabled` (Rf-10, Rf-13).
- [ ] La ruta `/admin/sales-analysis` ya no existe y el menú de SuperAdmin no la muestra.
- [ ] Sin red aparece error con reintento (Rf-14).
- [ ] Revisado en restaurante, venta por peso y retail (§10).

Si se quieren pruebas automáticas de frontend habría que añadir Vitest; no se incluye sin autorización.

### 8.6 Comandos

```bash
php artisan route:list --path=sales
php artisan test
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
npx tsc --noEmit
pnpm lint
```

## 9. Fases

Cada fase termina con revisión del diff (sin sobreingeniería ni duplicados), verificación y espera de autorización.

| Fase | Contenido | Se verifica con |
|---|---|---|
| 1 | Enums PHP, scope `notFullyRefunded`, `WeekdaySalesCalc` y su test | 8.1 y tests existentes de estadísticas |
| 2 | Service, FormRequest, endpoint del cliente, factory y tests | 8.2 y 8.3 |
| 3 | Endpoint de SuperAdmin y tests | 8.4 y suite completa en ambos motores |
| 4 | Enums TS, modelos, utils, servicio y componente reutilizable | `tsc` y lint |
| 5 | Sección en Estadísticas | Lista 8.5 (cliente) |
| 6 | ~~Página, ruta y menú de SuperAdmin~~ → sección en el detalle del tenant | Lista 8.5 (detalle del tenant) |
| 7 | Revisión 1 (§12): quitar página, ruta, menú y endpoint de opciones; sección en el detalle del tenant | `tsc`, lint, suite en ambos motores y lista 8.5 |
| 8 | Revisión 2 (§13): quitar selección de días y rango libre de fechas | `tsc`, lint, suite en ambos motores y lista 8.5 |

## 10. Cumplimiento de reglas

| Regla | Cómo se cumple |
|---|---|
| §1 Aislamiento | Cliente: `TenantScope` y filtro explícito. SuperAdmin: filtro explícito (D7) y pruebas con dos negocios |
| §2 Acceso | `permission:viewStatistics`; `SuperAdminMiddleware`; rango validado; errores genéricos |
| §3 Exactitud | Conteos y promedios calculados en backend |
| §4 Venta no se pierde | No aplica: solo lectura |
| §5 Capas | Controller → FormRequest → Service; HTTP solo en `services/`; sin `DB::transaction()` |
| §6 Enums | Días, estados, resultado y tipo de periodo; también en tests |
| §7 Migraciones | No hay cambios de esquema |
| §8 Sin duplicación | Un componente, un service, una regla de venta; reutiliza `MonthPicker`, `useListTenantBranches`, `useBranchList`, el patrón de `TenantBranchesSection` y el menú de secciones de `TenantFormNav` |
| §9 Verificación | Sección 8 |
| §10 Tipos de negocio | No depende de `features`; respeta sucursales |
| `CLAUDE.md` | Un componente por archivo, `Select` envuelto, Formik + Yup con `noValidate`, Tailwind, `lucide-react`, `env()` no se usa, variables en inglés, `use` al inicio |

## 11. Riesgos y puntos a confirmar

1. **Refactor de `averageTicket`:** cambia código en producción; lo cubren los tests existentes y `sales_count_matches_average_ticket`.
2. **Admin con una sola sucursal activa:** Rf-10 pide preseleccionar la única sucursal autorizada y también que "todas" incluya las desactivadas para el Admin. **Decidido:** se preselecciona solo a usuarios no Admin.
3. **Constitución §2:** su texto no menciona `SuperAdminMiddleware`. No se modifica sin decisión del responsable.
4. **Órdenes sin `sistema_id`:** solo aparecen en "todas" para Admin y SuperAdmin.
5. **Documentación:** al cerrar, proponer añadir los endpoints a `CLAUDE.md` (ya no hay ruta de página en SuperAdmin).
6. **Enter dentro del formulario del tenant (Revisión 1):** las secciones del detalle viven dentro del `<form>` de edición. Con la Revisión 2 el componente ya no tiene campos de fecha ni botones de envío (solo selectores y botones `type="button"`), así que Enter no puede enviarlo y se retiró el bloqueo de `onKeyDown`.
7. **Una petición más al abrir el detalle (Revisión 1):** el análisis consulta el mes en curso al abrir el detalle, como las demás secciones. Decidido: se acepta.

## 12. Revisión 1 — de página propia a sección del detalle del tenant

### 12.1 Qué cambia

| Antes (fases 3 y 6 implementadas) | Después |
|---|---|
| Página `/admin/sales-analysis` con selector de negocio | Sección "Análisis de ventas" en el detalle del tenant (`TenantFormPage`, solo edición), después de "Actividad" |
| `GET /super-admin/sales-analysis/tenants` (opciones del selector) | Se elimina |
| Estado "Elige un negocio" y reinicio de sucursal al cambiar de negocio | No aplican: el negocio es el del detalle |
| Bloque de filtros dentro de un `<form noValidate>` | `<div>` (no puede haber formularios anidados) |

### 12.2 Qué se elimina de lo implementado

- `pages/SuperAdmin/SalesAnalysis/` completo (`SalesAnalysisPage.tsx`, `useSalesAnalysisPage.ts`, `partials/SelectAnalysisTenant.tsx`).
- `SuperAdminRoutes.SalesAnalysis` (`enums/RoutesEnum.ts`), su ruta lazy (`router/modules/superadmin.routes.tsx`) y su entrada en `SuperAdminSidebarNav.tsx` (con el import de `ChartColumn`).
- `ApiRoutes.SuperAdminSalesAnalysis`, `useSalesAnalysisTenants` (servicio) e `ISalesAnalysisTenant` (modelo).
- `TenantSalesAnalysisController::tenants()`, su ruta y el test `lists_all_non_deleted_tenants`.

### 12.3 Qué se crea o modifica

Ver las filas de §2.2: sección y hook nuevos en `components/SuperAdmin/Tenants/TenantSalesAnalysisSection/`, montaje en `TenantFormPage.tsx`, entrada en `TenantFormNav.tsx`, y los dos ajustes a `SalesWeekdayAnalysis.tsx` y `PeriodFilter.tsx`.

### 12.4 Sin cambios

`useSuperAdminSalesByWeekday`, el endpoint `GET /super-admin/tenant/{tenant}/sales-by-weekday`, `SalesByWeekdayService`, el cálculo, el componente reutilizable (salvo lo anterior) y el panel del cliente. No hay migraciones.

## 13. Revisión 2 — menos interacción: sin selección de días ni rango

### 13.1 Qué cambia

| Antes | Después |
|---|---|
| Tipo de periodo: Mes, Año o Rango de fechas | Solo Mes y Año (selector de tipo + `MonthPicker` o año) |
| Botones para elegir días de la semana, estado "Excluido" | Siempre los siete días; sin selección |
| La API recibe `weekdays[]` | La API solo recibe `from`, `to` y `branch_id` |
| Validación de rango en frontend (Yup) y en backend | Solo en backend (protege al endpoint); la interfaz no puede producir un periodo inválido |
| Sucursal | Sin cambios (se conserva) |
| Mapa de siete celdas con el día de menor venta resaltado y su resumen | Sin cambios |

### 13.2 Backend

- `WeekdayStatusEnum`: se elimina `EXCLUDED`.
- `WeekdaySalesCalc::buildCells(grouped)`: sin el parámetro de días elegidos ni la rama `excluded`.
- `SalesByWeekdayService::analyze(tenantId, from, to, branchIds)`: sin `weekdays`.
- `SalesByWeekdayRequest`: se eliminan las reglas de `weekdays` y el método `weekdays()`.
- Controladores del cliente y de SuperAdmin: dejan de pasar `weekdays`.
- Tests: se eliminan `excluded_days_do_not_compete` y `rejects_invalid_weekdays`; los demás se ajustan a la nueva firma. Se conservan los tests de rango (`rejects_invalid_periods`, `accepts_366_days`, `single_date_range`), porque el endpoint sigue validándolos.

### 13.3 Frontend (`resources/js/`)

- Se eliminan `components/salesByWeekday/filters/WeekdayToggles.tsx`, `utils/salesPeriodSchema.ts` y `toggleWeekday`.
- `enums/WeekdayStatusEnum.ts`: se elimina `Excluded`. `enums/SalesPeriodTypeEnum.ts`: se elimina `Range`.
- `models/ISalesByWeekday.ts`: se elimina `weekdays` de los valores del formulario y de los parámetros, y `from`/`to` de los valores del formulario.
- `useSalesWeekdayFilters.ts`: sin `validationSchema` y sin `weekdays`; `params` ya nunca es nulo.
- `PeriodFilter.tsx`: sin los dos `Input` de fecha ni el bloqueo de Enter. `SelectSalesPeriodType.tsx`: sin la opción "Rango de fechas".
- `WeekdayCell.tsx`: sin la rama de celda excluida (icono `EyeOff`).
- `SalesWeekdayAnalysis.tsx`: sin `WeekdayToggles`.

### 13.4 Sin cambios

El cálculo de promedios y empates, el endpoint (rutas, permisos, resolución de sucursales), el filtro de sucursal, los estados de carga, vacío y error, y las secciones del cliente y del detalle del tenant. No hay migraciones.
