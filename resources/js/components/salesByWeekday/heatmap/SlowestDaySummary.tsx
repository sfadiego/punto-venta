import { TrendingDown } from "lucide-react";
import { WeekdayComparisonEnum } from "@/enums/WeekdayComparisonEnum";
import { WEEKDAY_LABELS } from "@/enums/WeekdayEnum";
import { ISalesByWeekday } from "@/models/ISalesByWeekday";

interface SlowestDaySummaryProps {
    data: ISalesByWeekday;
}

export const SlowestDaySummary = ({ data }: SlowestDaySummaryProps) => {
    const slowest = data.days.filter((cell) => cell.is_slowest);

    if (data.comparison === WeekdayComparisonEnum.NoDifference) {
        return <p className="text-sm text-stone-600">Sin diferencia entre los días</p>;
    }

    if (data.comparison === WeekdayComparisonEnum.NotEnoughData) {
        return <p className="text-sm text-stone-600">Se necesitan al menos dos días con movimiento para comparar</p>;
    }

    const names = new Intl.ListFormat("es", { style: "long", type: "conjunction" }).format(
        slowest.map((cell) => WEEKDAY_LABELS[cell.weekday]),
    );

    return (
        <p className="flex items-center gap-2 text-sm font-semibold text-stone-900">
            <TrendingDown size={16} aria-hidden="true" />
            Menor venta: {names} · {slowest[0]?.average?.toFixed(1)}
        </p>
    );
};
