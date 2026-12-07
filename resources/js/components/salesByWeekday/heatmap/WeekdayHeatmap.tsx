import { ISalesByWeekday } from "@/models/ISalesByWeekday";
import { getHeatLevel, getMaxAverage, HEAT_LEVEL_CLASSES, HEAT_LEVELS } from "@/utils/salesByWeekday";
import { SlowestDaySummary } from "./SlowestDaySummary";
import { WeekdayCell } from "./WeekdayCell";

interface WeekdayHeatmapProps {
    data: ISalesByWeekday;
}

export const WeekdayHeatmap = ({ data }: WeekdayHeatmapProps) => {
    const max = getMaxAverage(data.days);

    return (
        <div className="space-y-3">
            <SlowestDaySummary data={data} />

            <div className="grid grid-cols-4 sm:grid-cols-7 gap-1.5">
                {data.days.map((cell) => (
                    <WeekdayCell key={cell.weekday} cell={cell} level={getHeatLevel(cell.average ?? 0, max)} />
                ))}
            </div>

            <div className="flex items-center gap-1.5 text-xs text-stone-500">
                <span>Menos</span>
                {HEAT_LEVELS.map((level) => (
                    <span key={level} className={`w-4 h-4 rounded ${HEAT_LEVEL_CLASSES[level]}`} aria-hidden="true" />
                ))}
                <span>Más</span>
            </div>
        </div>
    );
};
