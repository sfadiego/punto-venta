import { UseQueryResult } from "@tanstack/react-query";
import { FormikProps } from "formik";
import { ISalesBranchOption, ISalesByWeekday, ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { hasMovement } from "@/utils/salesByWeekday";
import { PeriodFilter } from "./filters/PeriodFilter";
import { SelectSalesBranch } from "./filters/SelectSalesBranch";
import { WeekdayHeatmap } from "./heatmap/WeekdayHeatmap";
import { SalesAnalysisState } from "./SalesAnalysisState";

interface SalesWeekdayAnalysisProps {
    /** Estado de los filtros: quien usa el componente lo crea para consultar con sus parámetros. */
    filters: FormikProps<ISalesWeekdayFilterValues>;
    query: Pick<UseQueryResult<ISalesByWeekday>, "data" | "isLoading" | "isError" | "isPaused" | "refetch">;
    /** Sucursales elegibles; null oculta el filtro (negocio sin sucursales activas). */
    branches: ISalesBranchOption[] | null;
    /** Permite la opción "Todas las sucursales". */
    allowAllBranches: boolean;
}

/**
 * Análisis de ventas por día de la semana: filtros, mapa de calor y estados de la vista. No conoce la
 * sesión ni las rutas: cada panel le entrega los filtros, el resultado de su consulta y sus sucursales.
 * Sus filtros son un <div> y no un <form>: en el detalle del tenant va dentro de su formulario de edición.
 */
export const SalesWeekdayAnalysis = ({ filters, query, branches, allowAllBranches }: SalesWeekdayAnalysisProps) => {
    const { data, isLoading, isError, isPaused, refetch } = query;

    // Sin red TanStack pausa la consulta y la carga nunca termina: se trata como error con reintento.
    const failed = isError || isPaused;
    const isEmpty = !failed && !!data && !hasMovement(data.days);

    return (
        <section className="bg-white border border-stone-200 rounded-2xl p-4 sm:p-5 space-y-4">
            <div>
                <h2 className="text-base font-semibold text-stone-900">Ventas por día de la semana</h2>
                <p className="text-xs text-stone-500 mt-0.5">Promedio de ventas por día con movimiento</p>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <PeriodFilter formik={filters} />
                {branches && (
                    <div className="w-full sm:w-52">
                        <SelectSalesBranch formik={filters} branches={branches} allowAll={allowAllBranches} />
                    </div>
                )}
            </div>

            <SalesAnalysisState isLoading={isLoading} isError={failed} isEmpty={isEmpty} onRetry={refetch} />

            {data && !failed && !isEmpty && <WeekdayHeatmap data={data} />}
        </section>
    );
};
