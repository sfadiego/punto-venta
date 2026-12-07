import { SalesPeriodTypeEnum } from "@/enums/SalesPeriodTypeEnum";
import { WeekdayStatusEnum } from "@/enums/WeekdayStatusEnum";
import { ISalesWeekdayCell, ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { localDateString } from "@/utils/dateUtils";

export const HEAT_LEVELS = [1, 2, 3, 4, 5] as const;
export type HeatLevel = (typeof HEAT_LEVELS)[number];

// Clases completas por nivel: Tailwind solo detecta nombres escritos enteros, nunca concatenados.
export const HEAT_LEVEL_CLASSES: Record<HeatLevel, string> = {
    1: "bg-amber-100 text-stone-900",
    2: "bg-amber-200 text-stone-900",
    3: "bg-amber-300 text-stone-900",
    4: "bg-amber-400 text-stone-900",
    5: "bg-amber-700 text-white",
};

// Selectores de los filtros del análisis: misma altura que los de MonthPicker.
export const COMPACT_SELECT_CLASS = "h-9 !px-3 !py-0";

/** Rango `{from, to}` (YYYY-MM-DD) del periodo elegido. */
export const resolvePeriodRange = (
    values: Pick<ISalesWeekdayFilterValues, "periodType" | "month" | "year">,
): { from: string; to: string } => {
    if (values.periodType === SalesPeriodTypeEnum.Year) {
        return { from: `${values.year}-01-01`, to: `${values.year}-12-31` };
    }

    const [year, month] = values.month.split("-").map(Number);
    return { from: `${values.month}-01`, to: localDateString(new Date(year, month, 0)) };
};

const isActive = (cell: ISalesWeekdayCell) => cell.status === WeekdayStatusEnum.Active;

/** Mayor promedio entre las celdas activas (0 si no hay). */
export const getMaxAverage = (days: ISalesWeekdayCell[]): number =>
    Math.max(0, ...days.filter(isActive).map((cell) => cell.average ?? 0));

/** Si existe alguna celda con movimiento. */
export const hasMovement = (days: ISalesWeekdayCell[]): boolean => days.some(isActive);

/** Nivel de color de 1 a 5, en una escala que parte de cero hasta el mayor promedio. */
export const getHeatLevel = (average: number, max: number): HeatLevel => {
    if (max <= 0) return 1;

    return Math.min(5, Math.max(1, Math.ceil((average / max) * 5))) as HeatLevel;
};
