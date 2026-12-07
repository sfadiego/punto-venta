import { TrendingDown } from "lucide-react";
import { WEEKDAY_LABELS, WEEKDAY_SHORT_LABELS } from "@/enums/WeekdayEnum";
import { WeekdayStatusEnum } from "@/enums/WeekdayStatusEnum";
import { ISalesWeekdayCell } from "@/models/ISalesByWeekday";
import { HEAT_LEVEL_CLASSES, HeatLevel } from "@/utils/salesByWeekday";

interface WeekdayCellProps {
    cell: ISalesWeekdayCell;
    /** Nivel de color; solo aplica a celdas activas. */
    level: HeatLevel;
}

const BASE = "rounded-lg px-1.5 py-2 min-h-24 flex flex-col gap-0.5 text-[11px]";

// El nombre completo queda en el title: la celda solo muestra la abreviatura.
export const WeekdayCell = ({ cell, level }: WeekdayCellProps) => {
    const day = (
        <abbr title={WEEKDAY_LABELS[cell.weekday]} className="text-[13px] font-semibold no-underline">
            {WEEKDAY_SHORT_LABELS[cell.weekday]}
        </abbr>
    );

    if (cell.status === WeekdayStatusEnum.NoMovement || cell.average === null) {
        return (
            <div className={`${BASE} bg-white border border-dashed border-stone-300 text-stone-600`}>
                {day}
                <span className="text-xl leading-tight">—</span>
                <abbr title="Sin movimiento" className="no-underline">Sin mov.</abbr>
            </div>
        );
    }

    return (
        <div className={`${BASE} ${HEAT_LEVEL_CLASSES[level]} ${cell.is_slowest ? "ring-2 ring-stone-900" : ""}`}>
            {day}
            <span className="text-xl font-bold leading-tight">{cell.average.toFixed(1)}</span>
            <span>{cell.total_sales} {cell.total_sales === 1 ? "vta" : "vtas"}</span>
            <span>{cell.days_with_movement} {cell.days_with_movement === 1 ? "día" : "días"}</span>
            {cell.is_slowest && (
                <span className="flex items-center gap-0.5 font-semibold">
                    <TrendingDown size={12} aria-hidden="true" /> Menor
                </span>
            )}
        </div>
    );
};
