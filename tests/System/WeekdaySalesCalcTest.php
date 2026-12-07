<?php

namespace Tests\System;

use App\Enums\WeekdayComparisonEnum;
use App\Enums\WeekdayEnum;
use App\Enums\WeekdayStatusEnum;
use App\Services\WeekdaySalesCalc;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/** Funciones puras: no tocan base de datos, por eso no extienden Tests\TestCase. */
class WeekdaySalesCalcTest extends TestCase
{
    private const ALL_DAYS = [1, 2, 3, 4, 5, 6, 7];

    /** @param array<int, array{total: int, days_with_movement: int}> $overrides */
    private function grouped(array $overrides): array
    {
        $grouped = WeekdaySalesCalc::groupByWeekday([]);

        return $overrides + $grouped;
    }

    private function cell(array $result, WeekdayEnum $weekday): array
    {
        return $result['days'][$weekday->value - 1];
    }

    public function test_effective_end_excludes_today_and_future(): void
    {
        $today = CarbonImmutable::parse('2025-06-18');

        $this->assertSame('2025-06-17', WeekdaySalesCalc::effectiveEnd(CarbonImmutable::parse('2025-06-30'), $today)->toDateString());
        $this->assertSame('2025-06-17', WeekdaySalesCalc::effectiveEnd(CarbonImmutable::parse('2025-06-18'), $today)->toDateString());
        $this->assertSame('2025-06-10', WeekdaySalesCalc::effectiveEnd(CarbonImmutable::parse('2025-06-10'), $today)->toDateString());
    }

    public function test_groups_only_dates_with_sales(): void
    {
        $grouped = WeekdaySalesCalc::groupByWeekday([
            '2025-06-02' => 4, // lunes
            '2025-06-09' => 6, // lunes
            '2025-06-03' => 0, // martes sin ventas: no cuenta
        ]);

        $this->assertSame(['total' => 10, 'days_with_movement' => 2], $grouped[WeekdayEnum::MONDAY->value]);
        $this->assertSame(['total' => 0, 'days_with_movement' => 0], $grouped[WeekdayEnum::TUESDAY->value]);
    }

    public function test_average_uses_days_with_movement(): void
    {
        $grouped = $this->grouped([WeekdayEnum::MONDAY->value => ['total' => 50, 'days_with_movement' => 5]]);

        $monday = $this->cell(WeekdaySalesCalc::buildCells($grouped), WeekdayEnum::MONDAY);

        $this->assertSame(10.0, $monday['average']);
        $this->assertSame(50, $monday['total_sales']);
        $this->assertSame(5, $monday['days_with_movement']);
        $this->assertSame(WeekdayStatusEnum::ACTIVE->value, $monday['status']);
    }

    public function test_marks_single_slowest_day(): void
    {
        [$comparison, $slowest] = WeekdaySalesCalc::resolveSlowest([1 => 10.0, 2 => 4.2, 3 => 7.5]);

        $this->assertSame(WeekdayComparisonEnum::SLOWEST_FOUND, $comparison);
        $this->assertSame([2], $slowest);
    }

    public function test_marks_all_tied_days_when_another_is_higher(): void
    {
        [$comparison, $slowest] = WeekdaySalesCalc::resolveSlowest([1 => 5.0, 2 => 5.0, 3 => 9.0]);

        $this->assertSame(WeekdayComparisonEnum::SLOWEST_FOUND, $comparison);
        $this->assertSame([1, 2], $slowest);
    }

    public function test_ties_use_unrounded_values(): void
    {
        // 4.04 y 4.00 se muestran ambos como 4.0, pero no empatan.
        $grouped = $this->grouped([
            WeekdayEnum::MONDAY->value => ['total' => 101, 'days_with_movement' => 25],
            WeekdayEnum::TUESDAY->value => ['total' => 100, 'days_with_movement' => 25],
            WeekdayEnum::WEDNESDAY->value => ['total' => 200, 'days_with_movement' => 25],
        ]);

        $result = WeekdaySalesCalc::buildCells($grouped);

        $this->assertSame(4.0, $this->cell($result, WeekdayEnum::MONDAY)['average']);
        $this->assertFalse($this->cell($result, WeekdayEnum::MONDAY)['is_slowest']);
        $this->assertTrue($this->cell($result, WeekdayEnum::TUESDAY)['is_slowest']);
    }

    public function test_reports_no_difference_when_all_equal(): void
    {
        $grouped = $this->grouped([
            WeekdayEnum::MONDAY->value => ['total' => 10, 'days_with_movement' => 2],
            WeekdayEnum::TUESDAY->value => ['total' => 15, 'days_with_movement' => 3],
        ]);

        $result = WeekdaySalesCalc::buildCells($grouped);

        $this->assertSame(WeekdayComparisonEnum::NO_DIFFERENCE, $result['comparison']);
        $this->assertNotContains(true, array_column($result['days'], 'is_slowest'));
    }

    public function test_reports_not_enough_data_with_less_than_two_days(): void
    {
        $grouped = $this->grouped([WeekdayEnum::MONDAY->value => ['total' => 10, 'days_with_movement' => 2]]);

        $this->assertSame(WeekdayComparisonEnum::NOT_ENOUGH_DATA, WeekdaySalesCalc::buildCells($grouped)['comparison']);
        $this->assertSame(WeekdayComparisonEnum::NOT_ENOUGH_DATA, WeekdaySalesCalc::buildCells($this->grouped([]))['comparison']);
    }

    public function test_returns_seven_cells_with_status(): void
    {
        $grouped = $this->grouped([WeekdayEnum::MONDAY->value => ['total' => 6, 'days_with_movement' => 2]]);

        $result = WeekdaySalesCalc::buildCells($grouped);

        $this->assertCount(7, $result['days']);
        $this->assertSame(self::ALL_DAYS, array_column($result['days'], 'weekday'));

        $this->assertSame(WeekdayStatusEnum::ACTIVE->value, $this->cell($result, WeekdayEnum::MONDAY)['status']);
        $this->assertSame(WeekdayStatusEnum::NO_MOVEMENT->value, $this->cell($result, WeekdayEnum::TUESDAY)['status']);

        $tuesday = $this->cell($result, WeekdayEnum::TUESDAY);
        $this->assertSame(0, $tuesday['total_sales']);
        $this->assertSame(0, $tuesday['days_with_movement']);
        $this->assertNull($tuesday['average']);
    }
}
