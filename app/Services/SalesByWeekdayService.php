<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Enums\WeekdayComparisonEnum;
use App\Models\MainOrderReportModel;
use App\Models\OrderModel;
use App\Models\Scopes\TenantScope;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Ventas por día de la semana de un negocio: consulta las ventas por fecha y delega el cálculo. */
class SalesByWeekdayService
{
    /**
     * @param  array<int, int>|null  $branchIds  null = sin filtro de sucursal; lista vacía = ningún resultado.
     * @return array{comparison: WeekdayComparisonEnum, days: array<int, array<string, mixed>>}
     */
    public function analyze(int $tenantId, CarbonInterface $from, CarbonInterface $to, ?array $branchIds): array
    {
        $end = WeekdaySalesCalc::effectiveEnd($to, now());
        $start = CarbonImmutable::instance($from)->startOfDay();

        $dailyCounts = $start->greaterThan($end) ? [] : $this->dailyCounts($tenantId, $start, $end, $branchIds);

        return WeekdaySalesCalc::buildCells(WeekdaySalesCalc::groupByWeekday($dailyCounts));
    }

    /** @return array<string, int> `Y-m-d` => ventas, solo fechas con ventas. */
    private function dailyCounts(int $tenantId, CarbonImmutable $start, CarbonImmutable $end, ?array $branchIds): array
    {
        // Sin TenantScope pero con SoftDeletes: SuperAdmin no tiene tenant resuelto, así que el filtro es explícito.
        // Sin conversión a UTC: created_at se guarda en la zona horaria de la aplicación.
        return OrderModel::withoutGlobalScope(TenantScope::class)
            ->where(OrderModel::TENANT_ID, $tenantId)
            ->where(OrderModel::ESTATUS_PEDIDO_ID, OrderStatusEnum::CLOSED->value)
            ->notFullyRefunded()
            ->whereBetween('created_at', [$start->startOfDay(), $end->endOfDay()])
            ->when($branchIds !== null, fn ($query) => $query->whereHas('sistema', fn ($q) => $q->whereIn(MainOrderReportModel::BRANCH_ID, $branchIds)))
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as sales')
            ->groupByRaw('DATE(created_at)')
            ->pluck('sales', 'sale_date')
            ->map(fn ($sales) => (int) $sales)
            ->all();
    }
}
