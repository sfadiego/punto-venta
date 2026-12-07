<?php

namespace Tests\System;

use App\Enums\OrderStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\WeekdayEnum;
use App\Enums\WeekdayStatusEnum;
use App\Models\OrderModel;
use App\Models\OrderReturnModel;
use App\Models\User;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsWeekdaySales;
use Tests\TestCase;

/**
 * Análisis de ventas por día de la semana (GET /api/admin/system/statistics/sales-by-weekday).
 * Junio de 2025 tiene 5 lunes: 2, 9, 16, 23 y 30.
 */
class SalesByWeekdayTest extends TestCase
{
    use BuildsWeekdaySales;

    private const URL = '/api/admin/system/statistics/sales-by-weekday';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2025-07-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function query(array $params = [], ?User $user = null)
    {
        return $this->getJson(self::URL.'?'.http_build_query($params + ['from' => '2025-06-01', 'to' => '2025-06-30']), $this->authHeaders($user));
    }

    private function mondayAfterQuery(array $params = []): array
    {
        return $this->mondayCell($this->query($params)->assertStatus(200)->json('data.days'));
    }

    #[DataProvider('nonSaleStatuses')]
    public function test_counts_only_closed_orders(OrderStatusEnum $status): void
    {
        $this->sale('2025-06-02 10:00:00');
        $this->sale('2025-06-02 11:00:00', null, [OrderModel::ESTATUS_PEDIDO_ID => $status->value]);

        $this->assertSame(1, $this->mondayAfterQuery()['total_sales']);
    }

    public static function nonSaleStatuses(): array
    {
        return collect(OrderStatusEnum::cases())
            ->reject(fn (OrderStatusEnum $status) => $status === OrderStatusEnum::CLOSED)
            ->mapWithKeys(fn (OrderStatusEnum $status) => [$status->name => [$status]])
            ->all();
    }

    public function test_ignores_soft_deleted_orders(): void
    {
        $this->sale('2025-06-02 10:00:00');
        $this->sale('2025-06-02 11:00:00')->delete();

        $this->assertSame(1, $this->mondayAfterQuery()['total_sales']);
    }

    public function test_counts_partially_refunded_and_zero_total_orders(): void
    {
        $partial = $this->sale('2025-06-02 10:00:00', null, [OrderModel::TOTAL => 100]);
        OrderReturnModel::factory()->create([OrderReturnModel::ORDER_ID => $partial->id, OrderReturnModel::REFUND_AMOUNT => 40]);
        $this->sale('2025-06-02 11:00:00', null, [OrderModel::TOTAL => 0]);

        $this->assertSame(2, $this->mondayAfterQuery()['total_sales']);
    }

    public function test_excludes_fully_refunded_orders(): void
    {
        $this->sale('2025-06-02 10:00:00');
        $refunded = $this->sale('2025-06-02 11:00:00', null, [OrderModel::TOTAL => 100]);
        OrderReturnModel::factory()->create([OrderReturnModel::ORDER_ID => $refunded->id, OrderReturnModel::REFUND_AMOUNT => 100]);

        $this->assertSame(1, $this->mondayAfterQuery()['total_sales']);
    }

    public function test_uses_creation_date_when_closed_another_day(): void
    {
        $this->sale('2025-06-02 10:00:00', null, ['closed_at' => '2025-06-04 09:00:00']);

        $cells = $this->cellsByWeekday($this->query()->json('data.days'));

        $this->assertSame(1, $cells[WeekdayEnum::MONDAY->value]['total_sales']);
        $this->assertSame(0, $cells[WeekdayEnum::WEDNESDAY->value]['total_sales']);
    }

    public function test_late_night_sale_stays_on_its_day(): void
    {
        $this->sale('2025-06-02 23:59:00');

        $cells = $this->cellsByWeekday($this->query()->json('data.days'));

        $this->assertSame(1, $cells[WeekdayEnum::MONDAY->value]['total_sales']);
        $this->assertSame(0, $cells[WeekdayEnum::TUESDAY->value]['total_sales']);
    }

    public function test_excludes_today(): void
    {
        Carbon::setTestNow('2025-06-10 12:00:00');
        $this->sale('2025-06-09 10:00:00');
        $this->sale('2025-06-10 09:00:00'); // martes en curso

        $cells = $this->cellsByWeekday($this->query()->json('data.days'));

        $this->assertSame(1, $cells[WeekdayEnum::MONDAY->value]['total_sales']);
        $this->assertSame(WeekdayStatusEnum::NO_MOVEMENT->value, $cells[WeekdayEnum::TUESDAY->value]['status']);
    }

    public function test_includes_both_ends_of_range(): void
    {
        $this->sale('2025-06-02 00:00:00');
        $this->sale('2025-06-09 23:59:59');
        $this->sale('2025-06-01 23:59:59'); // domingo anterior al rango
        $this->sale('2025-06-10 00:00:00'); // martes posterior al rango

        $cells = $this->cellsByWeekday($this->query(['from' => '2025-06-02', 'to' => '2025-06-09'])->json('data.days'));

        $this->assertSame(2, $cells[WeekdayEnum::MONDAY->value]['total_sales']);
        $this->assertSame(0, $cells[WeekdayEnum::SUNDAY->value]['total_sales']);
        $this->assertSame(0, $cells[WeekdayEnum::TUESDAY->value]['total_sales']);
    }

    public function test_single_date_range(): void
    {
        $this->sale('2025-06-02 10:00:00');
        $this->sale('2025-06-09 10:00:00');

        $this->assertSame(1, $this->mondayAfterQuery(['from' => '2025-06-02', 'to' => '2025-06-02'])['total_sales']);
    }

    #[DataProvider('invalidPeriods')]
    public function test_rejects_invalid_periods(array $params): void
    {
        $this->query($params + ['from' => '2025-06-01', 'to' => '2025-06-30'])->assertStatus(400);
    }

    public static function invalidPeriods(): array
    {
        return [
            'inverted' => [['from' => '2025-06-30', 'to' => '2025-06-01']],
            '367 days' => [['from' => '2024-01-01', 'to' => '2025-01-01']],
            'missing from' => [['from' => '']],
            'missing to' => [['to' => '']],
            'impossible date' => [['to' => '2025-02-30', 'from' => '2025-02-01']],
            'wrong format' => [['from' => '01/06/2025']],
        ];
    }

    public function test_accepts_366_days(): void
    {
        $this->query(['from' => '2024-01-01', 'to' => '2024-12-31'])->assertStatus(200);
    }

    public function test_filters_by_branch(): void
    {
        $this->enableMultiBranch();
        $branchA = $this->branch();
        $branchB = $this->branch();
        $this->sale('2025-06-02 10:00:00', $this->register($branchA->id)->id);
        $this->sale('2025-06-02 11:00:00', $this->register($branchB->id)->id);
        $this->sale('2025-06-02 12:00:00', $this->register($branchB->id)->id);

        $this->assertSame(1, $this->mondayAfterQuery(['branch_id' => $branchA->id])['total_sales']);
        $this->assertSame(2, $this->mondayAfterQuery(['branch_id' => $branchB->id])['total_sales']);
    }

    public function test_all_branches_for_admin_includes_inactive_and_unassigned(): void
    {
        $this->enableMultiBranch();
        $inactive = $this->branch(null, false);
        $this->sale('2025-06-02 10:00:00', $this->register($this->branch()->id)->id);
        $this->sale('2025-06-02 11:00:00', $this->register($inactive->id)->id);
        $this->sale('2025-06-02 12:00:00', $this->register()->id); // caja sin sucursal

        $this->assertSame(3, $this->mondayAfterQuery()['total_sales']);
    }

    public function test_all_branches_for_non_admin_only_authorized(): void
    {
        $this->enableMultiBranch();
        $mine = $this->branch();
        $other = $this->branch();
        $this->sale('2025-06-02 10:00:00', $this->register($mine->id)->id);
        $this->sale('2025-06-02 11:00:00', $this->register($other->id)->id);
        $this->sale('2025-06-02 12:00:00', $this->register()->id);

        $employee = User::factory()->create([User::ROL_ID => RoleEnum::EMPLOYE->value, User::TENANT_ID => $this->tenantId()]);
        $this->grantPermission(RoleEnum::EMPLOYE, 'viewStatistics');
        $employee->branches()->attach($mine->id, [User::TENANT_ID => $this->tenantId()]);

        $monday = $this->mondayCell($this->query([], $employee)->assertStatus(200)->json('data.days'));

        $this->assertSame(1, $monday['total_sales']);
    }

    public function test_sales_count_matches_average_ticket(): void
    {
        $this->sale('2025-06-02 10:00:00', null, [OrderModel::TOTAL => 100]);
        $this->sale('2025-06-03 10:00:00', null, [OrderModel::TOTAL => 0]);
        $refunded = $this->sale('2025-06-04 10:00:00', null, [OrderModel::TOTAL => 100]);
        OrderReturnModel::factory()->create([OrderReturnModel::ORDER_ID => $refunded->id, OrderReturnModel::REFUND_AMOUNT => 100]);

        $weekdaySales = array_sum(array_column($this->query()->json('data.days'), 'total_sales'));
        $ticket = OrderModel::averageTicket(Carbon::parse('2025-06-01'), Carbon::parse('2025-06-30')->endOfDay());

        $this->assertSame($ticket['orders_count'], $weekdaySales);
    }
}
