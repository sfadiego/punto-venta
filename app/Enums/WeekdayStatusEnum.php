<?php

namespace App\Enums;

/** Estado de la celda de un día de la semana en el análisis de ventas. */
enum WeekdayStatusEnum: string
{
    case ACTIVE = 'active';
    case NO_MOVEMENT = 'no_movement';
}
