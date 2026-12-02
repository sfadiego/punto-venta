# Constitución del proyecto

Principios no negociables del POS. Si una decisión de código los contradice, se corrige la decisión, no el principio. El detalle de cada regla vive en `CLAUDE.md` y en `.claude/skills/`; este documento solo fija **qué no se puede romper y por qué**.

## 1. Aislamiento entre tenants
Los datos de un negocio nunca son visibles para otro. Todo modelo usa `HasTenant`; todo `exists:`/`unique:` filtra por `tenant_id`.
*Por qué:* una fuga entre negocios es el peor fallo posible del sistema.

## 2. Todo endpoint declara su acceso
Ninguna ruta nueva existe sin `role.admin` o `permission:xxx`. Los reportes validan rango de fechas y los errores no exponen detalles internos.
*Por qué:* un endpoint sin dueño es una puerta abierta. Ver `seguridad-endpoints`.

## 3. El dinero y el inventario son exactos
Cobros, devoluciones, caja y stock se calculan en el backend, con decimales validados. El cliente nunca es fuente de verdad de un monto.
*Por qué:* un error de centavos se repite en cada venta.

## 4. La venta no se pierde ni se duplica
Una acción que no se deshace (pagar, imprimir, vaciar carrito) solo corre tras confirmar que lo previo llegó al servidor. Reintentar una petición debe ser seguro (cantidades absolutas, no incrementos).
*Por qué:* el cajón y el ticket no tienen "deshacer". Ver `optimizacion-peticiones`.

## 5. Capas con una sola responsabilidad
Backend: controller delgado → FormRequest valida → Service decide. Sin `DB::transaction()` manual (lo hace `TransactionMiddleware`).
Frontend: HTTP solo en `services/useXxxService.ts`; lógica en hooks; funciones puras en `utils/`.
*Por qué:* cada regla de negocio debe existir en un único lugar.

## 6. Los valores con nombre viven en enums
Ningún string o número literal si ya existe un enum (PHP en `app/Enums/`, TS en `enums/`), tampoco en tests.
*Por qué:* un rename debe romper la compilación, no fallar en silencio en producción.

## 7. La base de datos cambia solo por migraciones
Columnas nuevas y borradas, siempre por migración, con nombres en inglés y cuidando los datos existentes.
*Por qué:* el esquema debe ser reproducible en cualquier entorno.

## 8. Cambios mínimos y sin duplicación
La solución más simple que cumple. Se reutiliza lo existente, no se deja código muerto y se consolida la lógica duplicada antes de cerrar un cambio.
*Por qué:* cada línea extra es una línea que mantener.

## 9. Lo verificable se verifica
Tras cada cambio: `npx tsc --noEmit` o lint en frontend, y tests en backend. Los tests deben pasar en MySQL y en SQLite.
*Por qué:* "debería funcionar" no es un criterio de cierre.

## 10. Todo flujo funciona en cualquier tipo de negocio activo
Un cambio no puede asumir un solo `BusinessTypeEnum`: se respetan los `features` (`sell_by_weight`, `is_retail`, `kitchen_view`…) y las sucursales (`multi_branch_enabled`).
*Por qué:* el mismo código atiende restaurantes, carnicerías y tiendas.

---

**Gobierno:** un principio solo cambia con decisión explícita del responsable del proyecto, y el cambio se refleja aquí y en `CLAUDE.md` en el mismo commit.
