<?php

namespace App\Enums;

/** Día de la semana según ISO-8601 (1 = lunes … 7 = domingo), igual que Carbon::dayOfWeekIso. */
enum WeekdayEnum: int
{
    case MONDAY = 1;
    case TUESDAY = 2;
    case WEDNESDAY = 3;
    case THURSDAY = 4;
    case FRIDAY = 5;
    case SATURDAY = 6;
    case SUNDAY = 7;
}
