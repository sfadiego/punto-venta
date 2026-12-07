<?php

namespace App\Models;

use App\Enums\OrderStatusEnum;
use App\Models\Traits\HasTenant;
use BackedEnum;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class OrderModel extends Model
{
    use HasFactory, HasTenant, SoftDeletes;

    protected $table = 'order';

    const NOMBRE_PEDIDO = 'nombre_pedido';

    const TOTAL = 'total';

    const SUBTOTAL = 'subtotal';

    const DESCUENTO = 'descuento';

    const COSTO_DOMICILIO = 'costo_domicilio';

    const ESTATUS_PEDIDO_ID = 'estatus_pedido_id';

    const SISTEMA_ID = 'sistema_id';

    const FECHA_INICIO = 'fecha_inicio';

    const FECHA_FINAL = 'fecha_final';

    const TENANT_ID = 'tenant_id';

    const IS_DELIVERY = 'is_delivery';

    const DELIVERY_ADDRESS = 'delivery_address';

    const DELIVERY_REFERENCE = 'delivery_reference';

    const PAYMENT_METHOD_ID = 'payment_method_id';

    const PROPINA = 'propina';

    const CUSTOMER_ID = 'customer_id';

    const IS_CREDIT = 'is_credit';

    const CREDIT_APPLIED_AT = 'credit_applied_at';

    const AMOUNT_PAID = 'amount_paid';

    const LAYAWAY_DUE_DATE = 'layaway_due_date';

    const CLOSED_AT = 'closed_at';

    protected $casts = [
        self::IS_CREDIT => 'boolean',
        self::AMOUNT_PAID => 'float',
        self::LAYAWAY_DUE_DATE => 'date:Y-m-d',
        self::CLOSED_AT => 'datetime',
    ];

    public static $ALLOWED_UPDATE = [
        self::DESCUENTO,
        self::NOMBRE_PEDIDO,
        self::ESTATUS_PEDIDO_ID,
        self::PAYMENT_METHOD_ID,
        self::PROPINA,
    ];

    protected $fillable = [
        self::TOTAL,
        self::SUBTOTAL,
        self::DESCUENTO,
        self::COSTO_DOMICILIO,
        self::PROPINA,
        self::NOMBRE_PEDIDO,
        self::ESTATUS_PEDIDO_ID,
        self::SISTEMA_ID,
        self::TENANT_ID,
        self::IS_DELIVERY,
        self::DELIVERY_ADDRESS,
        self::DELIVERY_REFERENCE,
        self::PAYMENT_METHOD_ID,
        self::CUSTOMER_ID,
        self::IS_CREDIT,
        self::AMOUNT_PAID,
        self::LAYAWAY_DUE_DATE,
        self::CLOSED_AT,
    ];

    protected static function booted(): void
    {
        // Fecha en que la venta se concreta, sea cual sea el flujo que la cierre (cobro, venta directa,
        // liquidación de un apartado) — base del plazo de devolución.
        static::saving(function (OrderModel $order) {
            // El estatus puede llegar como entero, texto o el propio enum (fábricas, asignaciones directas).
            $status = $order->estatus_pedido_id instanceof BackedEnum ? $order->estatus_pedido_id->value : $order->estatus_pedido_id;

            if ((int) $status === OrderStatusEnum::CLOSED->value && $order->closed_at === null) {
                $order->closed_at = now();
            }
        });
    }

    /**
     * Agrega `refunded_amount`: lo reembolsado por devoluciones de la orden. Las ventas netas de los
     * reportes y estadísticas restan esto a la venta original (la devolución se atribuye a la orden que
     * devuelve, no a la fecha ni sesión en que se procesó).
     */
    public function scopeWithRefundedAmount(Builder $query): Builder
    {
        return $query->withSum('orderReturns as refunded_amount', OrderReturnModel::REFUND_AMOUNT);
    }

    /**
     * Órdenes que siguen contando como venta: las de total cero, o aquellas cuyo importe no se reembolsó
     * por completo. Es la regla única de "venta" para el ticket promedio y el análisis por día de la semana.
     */
    public function scopeNotFullyRefunded(Builder $query): Builder
    {
        $total = DB::getQueryGrammar()->wrap(self::TOTAL);

        return $query->whereRaw("({$total} <= 0 OR ".self::refundedAmountSql()." < {$total})");
    }

    /**
     * SQL del total reembolsado de una orden, para usar dentro de consultas crudas (whereRaw/selectRaw)
     * donde una relación no sirve. `$orderRef` es cómo se llama la orden en esa consulta (tabla o alias).
     */
    public static function refundedAmountSql(?string $orderRef = null): string
    {
        $orderRef ??= DB::getQueryGrammar()->wrapTable((new static)->getTable());

        return "(SELECT COALESCE(SUM(r.refund_amount), 0) FROM order_returns r WHERE r.order_id = {$orderRef}.id)";
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethodModel::class, self::PAYMENT_METHOD_ID);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerModel::class, self::CUSTOMER_ID);
    }

    /** Devoluciones de la orden (retail), la más reciente primero. */
    public function orderReturns(): HasMany
    {
        return $this->hasMany(OrderReturnModel::class, OrderReturnModel::ORDER_ID)->latest()->latest('id');
    }

    public function layawayPayments(): HasMany
    {
        return $this->hasMany(OrderLayawayPaymentModel::class, OrderLayawayPaymentModel::ORDER_ID)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function sistema(): BelongsTo
    {
        return $this->belongsTo(MainOrderReportModel::class, self::SISTEMA_ID);
    }

    /**
     * Una orden no tiene branch_id propio — pertenece a la sucursal de la caja (sistema)
     * en la que se creó. Sin sucursal (tenant sin la feature, o caja sin branch_id), no
     * hay nada que restringir. Admin siempre pasa vía User::canAccessBranch().
     */
    public function isAccessibleByUser(User $user): bool
    {
        $branchId = $this->sistema?->branch_id;

        return $branchId === null || $user->canAccessBranch($branchId);
    }

    public function orderProducts(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, 'pedido_id')
            ->where(function ($query) {
                $query->whereHas('product')
                    ->orWhereNotNull('nombre_extra');
            })
            ->with(['product', 'variant']);
    }

    public function status(): HasOne
    {
        return $this->hasOne(OrderStatusModel::class, 'id', 'estatus_pedido_id');
    }

    public function totalAndSubTotalOrder(): array
    {
        $orderDiscount = $this->descuento ?? 0;
        $orderSubtotal = $this->totalOrderProducts();
        if (! $this->descuento) {
            $orderTotal = $orderSubtotal;
        } else {
            $discount = $orderSubtotal * ($orderDiscount / 100);
            $orderTotal = $orderSubtotal - $discount;
        }

        return [
            'total' => $orderTotal,
            'subtotal' => $orderSubtotal,
        ];
    }

    public function totalOrderProducts(): float
    {
        return (float) DB::table('order_product')
            ->where('pedido_id', $this->id)
            ->where(function ($q) {
                $q->whereNotNull('producto_id')->orWhereNotNull('nombre_extra');
            })
            // El precio unitario de cada línea incluye la suma de sus toppings (copia del momento de la venta).
            ->selectRaw('ROUND(SUM((precio + COALESCE((SELECT SUM(a.price * a.quantity) FROM order_product_addons a WHERE a.order_product_id = order_product.id), 0)) * cantidad * (1 - COALESCE(descuento, 0) / 100.0)), 2) as total')
            ->value('total') ?? 0.0;
    }

    public static function hasActiveOrders(MainOrderReportModel $system): int
    {
        return static::where('sistema_id', $system->id)
            ->whereIn('estatus_pedido_id', [
                OrderStatusEnum::IN_PROCESS->value,
                OrderStatusEnum::SERVED->value,
                OrderStatusEnum::PENDING_CONFIRMATION->value,
            ])
            ->whereNull('deleted_at')
            ->count();
    }

    /**
     * averageTicket — ingresos totales y ticket promedio de las ventas cerradas en el rango
     * dado. A diferencia de sumar cantidades (kg + piezas no son comparables), el monto en
     * pesos sí es una métrica coherente sin importar la mezcla de unidades del catálogo.
     */
    public static function averageTicket(?Carbon $start = null, ?Carbon $end = null, ?int $sistemaId = null, ?int $branchId = null): array
    {
        $query = static::where(self::ESTATUS_PEDIDO_ID, OrderStatusEnum::CLOSED->value);

        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }

        if ($sistemaId) {
            $query->where(self::SISTEMA_ID, $sistemaId);
        }

        if ($branchId) {
            $query->whereHas('sistema', fn ($q) => $q->where(MainOrderReportModel::BRANCH_ID, $branchId));
        }

        // Ventas netas de devoluciones: lo reembolsado de estas órdenes se resta, y una venta devuelta por
        // completo ya no cuenta como venta (ni baja el ticket promedio).
        $totalReturns = (float) round(OrderReturnModel::whereIn(OrderReturnModel::ORDER_ID, (clone $query)->select('id'))->sum(OrderReturnModel::REFUND_AMOUNT), 2);
        $totalRevenue = (float) round($query->sum(self::TOTAL) - $totalReturns, 2);
        $ordersCount = (clone $query)->notFullyRefunded()->count();

        return [
            'total_revenue' => $totalRevenue,
            'total_returns' => $totalReturns,
            'orders_count' => $ordersCount,
            'average_ticket' => $ordersCount > 0 ? round($totalRevenue / $ordersCount, 2) : 0,
        ];
    }
}
