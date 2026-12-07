<?php

namespace App\Services;

use App\Enums\WeekdayComparisonEnum;
use App\Enums\WeekdayEnum;
use App\Enums\WeekdayStatusEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Cálculo puro del análisis de ventas por día de la semana: sin base de datos ni request.
 * Solo se comparan los días con movimiento; el promedio de un día de la semana es
 * ventas ÷ cantidad de fechas con ventas de ese día.
 */
class WeekdaySalesCalc
{
    /** Menor entre `$to` y ayer: el día en curso está incompleto y las fechas futuras no tienen ventas. */
    public static function effectiveEnd(CarbonInterface $to, CarbonInterface $today): CarbonImmutable
    {
        $yesterday = CarbonImmutable::instance($today)->startOfDay()->subDay();
        $end = CarbonImmutable::instance($to)->startOfDay();

        return $end->lessThan($yesterday) ? $end : $yesterday;
    }

    /**
     * @param  array<string, int>  $dailyCounts  `Y-m-d` => ventas; solo fechas con ventas.
     * @return array<int, array{total: int, days_with_movement: int}> Indexado por día ISO (1–7).
     */
    public static function groupByWeekday(array $dailyCounts): array
    {
        $grouped = [];
        foreach (WeekdayEnum::cases() as $weekday) {
            $grouped[$weekday->value] = ['total' => 0, 'days_with_movement' => 0];
        }

        foreach ($dailyCounts as $date => $sales) {
            if ($sales <= 0) {
                continue;
            }

            $weekday = CarbonImmutable::parse($date)->dayOfWeekIso;
            $grouped[$weekday]['total'] += $sales;
            $grouped[$weekday]['days_with_movement']++;
        }

        return $grouped;
    }

    /**
     * Compara los promedios sin redondear de los días comparables.
     *
     * @param  array<int, float>  $averages  Día ISO => promedio.
     * @return array{0: WeekdayComparisonEnum, 1: array<int, int>} Resultado y días con menor promedio.
     */
    public static function resolveSlowest(array $averages): array
    {
        if (count($averages) < 2) {
            return [WeekdayComparisonEnum::NOT_ENOUGH_DATA, []];
        }

        $min = min($averages);
        if ($min === max($averages)) {
            return [WeekdayComparisonEnum::NO_DIFFERENCE, []];
        }

        $slowest = array_keys(array_filter($averages, fn (float $average) => $average === $min));

        return [WeekdayComparisonEnum::SLOWEST_FOUND, $slowest];
    }

    /**
     * @param  array<int, array{total: int, days_with_movement: int}>  $grouped
     * @return array{comparison: WeekdayComparisonEnum, days: array<int, array<string, mixed>>}
     */
    public static function buildCells(array $grouped): array
    {
        $averages = [];
        foreach ($grouped as $day => $group) {
            if ($group['days_with_movement'] > 0) {
                $averages[$day] = (float) ($group['total'] / $group['days_with_movement']);
            }
        }

        [$comparison, $slowest] = self::resolveSlowest($averages);

        $days = [];
        foreach (WeekdayEnum::cases() as $weekday) {
            $day = $weekday->value;
            $active = isset($averages[$day]);

            $days[] = [
                'weekday' => $day,
                'status' => ($active ? WeekdayStatusEnum::ACTIVE : WeekdayStatusEnum::NO_MOVEMENT)->value,
                'total_sales' => $active ? $grouped[$day]['total'] : 0,
                'days_with_movement' => $active ? $grouped[$day]['days_with_movement'] : 0,
                'average' => $active ? round($averages[$day], 1) : null,
                'is_slowest' => in_array($day, $slowest, true),
            ];
        }

        return ['comparison' => $comparison, 'days' => $days];
    }
}
