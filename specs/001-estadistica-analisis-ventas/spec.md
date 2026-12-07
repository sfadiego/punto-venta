# 001 — Análisis de ventas por día de la semana

**Estado:** borrador, pendiente de aprobación · **Revisión 1:** el análisis de SuperAdmin pasa de una página propia a una sección del detalle del tenant (§2, HU-5, Rf-13). **Revisión 2:** menos interacción: se quitan la selección de días de la semana y el rango libre de fechas; el periodo es solo mes o año (HU-2, HU-3, Rf-5, Rf-7, Rf-8, Rf-9, Rf-14).

## 1. Contexto

El sistema es un POS multi-tenant que atiende restaurantes, negocios de venta por peso y tiendas, con sucursales opcionales (`multi_branch_enabled`).

La página de Estadísticas del cliente (`/statistics`) muestra hoy, por mes, productos más vendidos, ticket promedio y reportes según el tipo de negocio. No permite saber **en qué días de la semana se vende menos**. El panel de SuperAdmin tampoco ofrece esta información sobre un negocio en particular.

Sin ese dato, las decisiones sobre promociones, días de descanso y personal se toman por intuición.

## 2. Objetivo

Determinar, **analizando solo los días con movimiento**, qué día de la semana tiene en promedio **menos ventas (en número, no en dinero)**, y mostrarlo en un mapa de calor de lunes a domingo mediante un **componente reutilizable** disponible en:

- la página de Estadísticas del cliente, y
- el detalle de un negocio en el panel de SuperAdmin (`TenantFormPage`, modo edición), como una sección más, analizando **ese negocio**.

### 2.1 Definiciones

| Término | Definición |
|---|---|
| Venta | Orden cerrada (`OrderStatusEnum::CLOSED`), no eliminada, y cuyo importe no haya sido reembolsado en su totalidad. Una orden de total cero cuenta como venta. |
| Fecha de la venta | Fecha de creación de la orden (`created_at`), en la zona horaria de la aplicación, común a todos los negocios. |
| Día con movimiento | Fecha del periodo, anterior a hoy, con al menos una venta. |
| Promedio de un día de la semana | Ventas en los días con movimiento de ese día de la semana ÷ número de esos días. |
| Sin movimiento | Día de la semana sin ningún día con movimiento en el periodo. No tiene promedio. |
| Día con menos venta | Día de la semana con el menor promedio entre los que tienen movimiento. |

### 2.2 Fuera de alcance

- Análisis por hora del día.
- Análisis por monto vendido, utilidad, productos o categorías.
- Vista agregada de todos los negocios o comparación entre negocios.
- Página propia de SuperAdmin ni selector de negocio: el análisis se consulta desde el detalle del negocio.
- Comparativo contra un periodo anterior.
- Calendario por fecha (un cuadro por día).
- Selección de días de la semana y rango libre de fechas: el análisis siempre muestra los siete días y el periodo es solo un mes o un año (Revisión 2).
- Exportación (CSV, PDF o imagen).
- Recomendaciones automáticas (promociones, personal).
- Tratamiento especial de festivos o cierres excepcionales.
- Funcionamiento sin conexión.

## 3. Historias de usuario

- **HU-1.** Como usuario con acceso a las estadísticas del negocio, quiero saber qué día de la semana tiene menos ventas, para planear promociones o ajustar personal.
- **HU-2.** Como usuario con acceso a las estadísticas, quiero comparar visualmente los días fuertes y flojos de la semana, para decidir turnos y días de descanso.
- **HU-3.** Como usuario con acceso a las estadísticas, quiero elegir un mes o un año, para analizar periodos específicos con la menor interacción posible.
- **HU-4.** Como usuario de un negocio con varias sucursales, quiero ver el análisis por sucursal, para detectar diferencias entre ellas.
- **HU-5.** Como SuperAdmin, quiero consultar el análisis desde el detalle de un negocio, para asesorarlo y dar soporte sin salir de su ficha.

## 4. Requisitos funcionales

Formato EARS: **Cuando** (evento), **Mientras** (estado), **Donde** (característica presente), **Si … entonces** (situación no deseada), o requisito siempre activo.

### Cálculo

**Rf-1. Conteo de ventas**
- El sistema deberá contar únicamente las órdenes que cumplan la definición de venta (§2.1), en todos los tipos de negocio.
- Si una orden está en proceso, cancelada, eliminada, servida sin cerrar, pendiente de confirmación o en apartado, entonces el sistema deberá excluirla.
- Cuando una orden cerrada tenga reembolsos por un importe menor a su total, el sistema deberá contarla como una venta.
- Cuando una orden creada en una fecha se cierre en otra, el sistema deberá contarla en la fecha de creación.
- Cuando se registre una devolución total sobre una venta pasada, el sistema deberá excluirla en las consultas posteriores.

**Rf-2. Asignación de fecha**
- El sistema deberá asignar cada venta a su día de la semana según la zona horaria de la aplicación, sin convertirla a UTC.
- Cuando una venta se cree a las 23:59 de un lunes, el sistema deberá contarla en el lunes.

**Rf-3. Promedios sobre días con movimiento**
- El sistema deberá comparar los días de la semana por su promedio y no por su total acumulado.
- Si una fecha no tiene ninguna venta, entonces el sistema deberá excluirla del cálculo.
- El sistema deberá excluir el día en curso, por estar incompleto, determinado con la fecha del servidor.
- Cuando el periodo contenga 5 lunes con movimiento y un total de 50 ventas en ellos, el sistema deberá mostrar para el lunes un promedio de 10.0.
- El sistema deberá mostrar los promedios redondeados a un decimal.

**Rf-4. Día con menos venta**
- Cuando haya al menos dos días de la semana comparables, el sistema deberá destacar el de menor promedio, indicando su nombre y su promedio.
- El sistema deberá determinar el menor promedio y los empates con los valores sin redondear.
- Si varios días empatan en el menor promedio y al menos otro tiene un promedio mayor, entonces el sistema deberá destacar todos los empatados.
- Si todos los días comparables tienen el mismo promedio, entonces el sistema deberá indicar que no hay diferencia entre ellos, sin destacar ninguno.
- Si hay menos de dos días comparables, entonces el sistema no deberá declarar un día con menos venta.

### Visualización

**Rf-5. Mapa de calor semanal**
- El sistema deberá mostrar siempre siete celdas, de lunes a domingo.
- Cada celda con movimiento deberá mostrar el nombre del día, su promedio, su total de ventas y el número de días con movimiento considerados.
- El sistema deberá graduar el color de cada celda en proporción a su promedio, en una escala de cero al mayor promedio comparable, con una leyenda.
- Si un día de la semana no tiene movimiento, entonces su celda deberá indicar "Sin movimiento", sin promedio ni color de escala.

**Rf-6. Diseño adaptable y accesible**
- El sistema deberá mostrar las siete celdas en pantallas desde 360 px de ancho sin desbordamiento horizontal.
- El sistema deberá comunicar el valor y el estado de cada celda con texto, sin depender únicamente del color.

### Filtros

**Rf-7. Periodo**
- Cuando el usuario abra el análisis, el sistema deberá mostrar el mes en curso.
- El sistema deberá permitir elegir únicamente un mes o un año calendario, sin otros filtros de periodo.
- Cuando el periodo incluya fechas futuras, el sistema deberá tratarlas como fechas sin movimiento.
- Cuando cambie el periodo o la sucursal, el sistema deberá actualizar las celdas y el día destacado, mostrando solo resultados de los filtros vigentes.
- El sistema deberá mostrar siempre los siete días, sin que el usuario tenga que seleccionar nada.
- El sistema deberá mantener estos filtros independientes de los demás bloques de la página.

**Rf-8. Validación del periodo**
Con solo mes o año la interfaz no puede producir un periodo inválido; estas reglas protegen al endpoint, que sigue recibiendo `from` y `to`.
- Si la fecha final es anterior a la inicial, entonces el backend deberá rechazar la petición con un error de validación.
- Si el rango supera 366 días, contando ambos extremos, entonces el backend deberá rechazar la petición con un error de validación.
- Si faltan fechas, no existen en el calendario o tienen formato inválido, entonces el backend deberá rechazar la petición con un error de validación.

**Rf-9. Días de la semana** — *retirado en la Revisión 2.* El análisis compara siempre los siete días; no hay selección, estado "Excluido" ni parámetro de días.

**Rf-10. Sucursales**
- Donde el negocio tenga activo `multi_branch_enabled`, el sistema deberá permitir filtrar por una sucursal o por todas las autorizadas, con "todas" por defecto.
- Mientras el usuario no sea Admin, "todas" deberá incluir únicamente las ventas de sus sucursales autorizadas.
- Mientras el usuario sea Admin o SuperAdmin, "todas" deberá incluir todas las ventas del negocio, incluidas las de sucursales desactivadas y las que no tengan sucursal.
- Si el usuario tiene una sola sucursal autorizada, entonces el sistema deberá mostrarla seleccionada.
- Si se solicita una sucursal sin acceso, de otro negocio, o en un negocio sin sucursales activas, entonces el sistema deberá denegar la consulta.
- Donde el negocio no tenga sucursales activas, el sistema deberá ocultar el filtro.

### Componente, acceso y estados

**Rf-11. Componente reutilizable**
- El sistema deberá usar en ambos paneles el mismo componente, que incluye filtros de periodo, días y sucursal, mapa de calor, día destacado y estados de la vista.
- El componente deberá recibir datos y opciones desde quien lo usa, sin depender de la sesión ni de las rutas de ningún panel.
- El sistema deberá calcular los resultados de ambos paneles con la misma lógica de backend.
- El sistema deberá aplicar la misma regla de venta que el ticket promedio, definida en un único lugar.

**Rf-12. Acceso del cliente**
- Donde el usuario tenga el permiso `viewStatistics`, sea cual sea su rol, el sistema deberá mostrar el análisis en la página de Estadísticas.
- Si un usuario sin ese permiso consulta el endpoint, entonces el sistema deberá denegar el acceso.
- Mientras la suscripción del negocio restrinja el acceso al resto del sistema, el sistema deberá aplicar la misma restricción al análisis.
- El sistema deberá incluir únicamente ventas del tenant del usuario autenticado.
- Si los demás bloques de la página no tienen datos, entonces el sistema deberá seguir mostrando el análisis.

**Rf-13. Acceso del SuperAdmin**
- El sistema deberá ofrecer el análisis como una sección del detalle de un negocio en el panel de SuperAdmin, con su entrada en el menú lateral de secciones, después de "Actividad".
- El sistema deberá mostrar la sección solo al editar un negocio existente, no al crear uno.
- Cuando el SuperAdmin abra el detalle de un negocio, el sistema deberá consultar el análisis de ese negocio con el mes en curso.
- El sistema deberá filtrar explícitamente todos los datos por el negocio del detalle.
- El sistema deberá mantener la sección independiente del formulario de edición del negocio: sus filtros no se guardan con él y ninguno de sus controles lo envía.
- El sistema deberá permitir consultar negocios desactivados o con suscripción vencida. Un negocio eliminado no tiene detalle y el endpoint responde 404.
- Si un usuario que no es SuperAdmin consulta el endpoint del panel, entonces el sistema deberá denegar el acceso.

**Rf-14. Estados de la vista**
- Mientras se cargan los datos, el sistema deberá mostrar un indicador de carga.
- Si no hay días con movimiento en el periodo, entonces el sistema deberá reemplazar el mapa por un mensaje explicativo, conservando los filtros.
- Si la consulta falla, incluso por falta de conexión, entonces el sistema deberá mostrar un mensaje de error sin detalles internos y permitir reintentar.

## 5. Decisiones tomadas

| Decisión | Motivo y consecuencia aceptada |
|---|---|
| Solo cuentan los días con movimiento | Un día de cierre no se confunde con un día flojo. Un día de la semana que rara vez tiene ventas se evalúa solo por las fechas en que las tuvo; el número de días considerados queda visible. |
| La fecha es la de creación, no la de cierre | Es el criterio de las estadísticas actuales. Apartados y ventas de madrugada cuentan en el día en que se crearon. |
| El día en curso se excluye | Un día incompleto bajaría su promedio. El primer día del mes, la vista por defecto aparece vacía. |
| Sin advertencia de muestra pequeña | Cada celda muestra cuántos días se consideraron. |
| Sin panel de detalle | Toda la información de cada día cabe en su celda. |

## 6. Cumplimiento de la constitución

- **Aislamiento (§1):** las rutas de SuperAdmin no resuelven tenant automáticamente; el filtro explícito de Rf-13 requiere pruebas con datos de al menos dos negocios.
- **Acceso (§2):** el cliente usa `permission:viewStatistics`; SuperAdmin usa `SuperAdminMiddleware`, como el resto de su panel. El texto de §2 solo menciona `role.admin` y `permission:xxx`; ajustarlo requiere decisión del responsable del proyecto.
- **Enums (§6):** los días de la semana y los tipos de periodo (mes y año) deberán definirse como enums.
- **Verificación (§9):** el cálculo, los filtros y los accesos deberán tener pruebas que pasen en MySQL y SQLite.
