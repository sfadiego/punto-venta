---
description: Planear e implementar un nuevo feature del POS por fases, con autorización entre fases
agent: plan
argument-hint: <descripción del feature>
---

# Nuevo feature

Feature solicitado: $ARGUMENTS

Si el feature está vacío o es ambiguo, pregúntame qué necesito antes de continuar.

## Paso 1 — Entender y explorar (sin tocar código)

1. Carga las skills del proyecto que apliquen según el alcance:
   - Frontend → `frontend-react`
   - Backend → `backend-laravel` y `seguridad-endpoints` (si hay rutas o endpoints nuevos)
   - Sucursales → `multi-sucursal`
   - Devoluciones → `devoluciones-venta`
   - Impresión o cajón → `impresion-cajon`
   - Carrito (TakeOrder/QuickSale) → `optimizacion-peticiones`
2. Busca código existente relacionado (modelos, services, hooks, componentes, enums) para **reutilizar** en vez de crear. Revisa también si ya hay lógica duplicable.
3. Identifica el impacto por tipo de negocio (`restaurante`, `venta_por_peso`, `retail`) y por rol (Admin / Empleado).

## Paso 2 — Proponer el plan (ALTO: esperar mi autorización)

Muéstrame, antes de escribir código:

- **Resumen** del feature en 2-3 líneas.
- **Lista de fases** numeradas, cada una pequeña y verificable por sí sola (por ejemplo: migración y modelo → service y endpoint → tests → servicio TanStack y UI).
- **Archivos** que se crearán o modificarán por fase.
- **Decisiones** que requieren mi opinión (solo las que no se pueden resolver con el código o con valores por defecto sensatos).
- **Riesgos**: multi-tenancy, permisos, datos existentes en migraciones, impacto en otros tipos de negocio.
- **Cumplimiento de reglas**: el plan debe seguir las reglas de `CLAUDE.md` y de las skills cargadas en el paso 1. Indica explícitamente cómo las cumple cada fase (permisos de rutas nuevas, enums en vez de literales, servicios TanStack, migraciones, tests, etc.). Si alguna regla choca con el feature, señálalo y pregúntame en vez de saltártela.

No toques código hasta que apruebe el plan.

## Paso 3 — Implementar UNA fase a la vez

Al terminar cada fase, reporta qué se hizo y espera mi autorización para la siguiente.

Reglas obligatorias (detalle en CLAUDE.md y las skills):

**Backend**
- Controllers delgados; validación en `FormRequest`; lógica en `Services`; respuestas con `Response::success()` / `Response::error()`.
- No usar `DB::transaction()` (lo maneja `TransactionMiddleware`).
- Modelos con `HasTenant`; `exists:` / `unique:` filtrados por `tenant_id`.
- Rutas nuevas con su nivel de acceso declarado (`role.admin` o `permission:xxx`).
- Todo cambio de esquema por migración, con columnas nuevas en inglés.
- `env()` solo dentro de `config/*.php`.
- Imports con `use` al inicio; nunca namespaces completos inline.

**Frontend**
- Nunca llamar axios directo: siempre vía `services/useXxxService.ts` (TanStack Query).
- Un componente por archivo con su hook; `DataTable` para tablas; inputs de `components/ui/form/input`; `<Select>` envuelto en un `SelectXxx`.
- Formik + Yup (validación solo en Yup, `noValidate` en el `<form>`).
- Tailwind sin `style={{}}`; iconos solo de `lucide-react`; componentes responsivos sin duplicar en `hidden`/`lg:hidden`.
- Funciones puras en `utils/`; contextos de página en `pages/<Feature>/`, no en `contexts/`.
- Rutas nuevas en `RoutesEnum.ts` y `admin.routes.tsx` con lazy loading.

**General**
- Variables en inglés.
- Nunca strings o valores literales si existe un enum; si el valor se repite y no tiene enum, créalo primero (PHP en `app/Enums/`, TS en `enums/`, reflejados 1:1).
- Cambios mínimos y simples. Haz una segunda revisión anti-sobreingeniería **antes** de escribir: sin código de más, sin código muerto, reutilizando lo existente.
- Si hay lógica duplicada (backend o frontend), consolídala antes de cerrar la fase.

## Paso 4 — Verificar cada fase

- **Segunda revisión del código creado**: relee el diff de la fase como un revisor externo, antes de correr tests.
  - Elimina la sobreingeniería: abstracciones, parámetros, opciones, props, configuraciones o casos "por si acaso" que la tarea no pidió.
  - Deja solo el código necesario para cumplir la tarea especificada; sin código muerto, comentarios de relleno ni imports sin uso.
  - Confirma que reutilizas lo existente en vez de duplicar.
  - Reporta en una línea lo que simplificaste o eliminaste.

- **Tests**: crea tests para los endpoints nuevos (basados en `php artisan route:list`), con factories (sin funciones nuevas para crear archivos) y enums en vez de literales. Incluye tests de autorización. Deben pasar en MySQL y en SQLite:
  - `php artisan test`
  - `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`
- **TypeScript**: `npx tsc --noEmit` y actualiza las interfaces afectadas.
- Reporta fallos tal cual, con su salida; no los ocultes.

## Paso 5 — Cierre

- Resume los cambios por fase, lo que quedó pendiente y lo que debo probar manualmente.
- Si el feature cambia comportamiento documentado, indica qué sección de `CLAUDE.md` o de las skills habría que actualizar (no la edites sin mi autorización).
- **Memoria**: si el feature introduce una nueva regla de negocio (o una decisión que no se deduce del código ni del historial de git), guárdala en la memoria del proyecto. Crea un archivo `project_*.md` con su línea en `MEMORY.md`, o actualiza uno existente en vez de duplicar. Incluye el **Why** y el **How to apply**. No guardes lo que ya está en el código, en `CLAUDE.md` o en git. Si no hay ninguna regla nueva, no guardes nada.
- **No hagas `git add`, commit ni `git stash`**: los commits los hago yo a mano. Solo informa qué archivos quedan pendientes.
