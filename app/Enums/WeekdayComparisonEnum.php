<?php

namespace App\Enums;

/** Resultado de comparar los días de la semana por su promedio de ventas. */
enum WeekdayComparisonEnum: string
{
    case SLOWEST_FOUND = 'slowest_found';
    case NO_DIFFERENCE = 'no_difference';
    case NOT_ENOUGH_DATA = 'not_enough_data';
}
