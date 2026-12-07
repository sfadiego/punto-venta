import { SalesPeriodTypeEnum } from "@/enums/SalesPeriodTypeEnum";
import { WeekdayComparisonEnum } from "@/enums/WeekdayComparisonEnum";
import { WeekdayEnum } from "@/enums/WeekdayEnum";
import { WeekdayStatusEnum } from "@/enums/WeekdayStatusEnum";

export interface ISalesWeekdayCell {
    weekday: WeekdayEnum;
    status: WeekdayStatusEnum;
    total_sales: number;
    days_with_movement: number;
    /** null cuando la celda no está activa (sin movimiento o excluida). */
    average: number | null;
    is_slowest: boolean;
}

export interface ISalesByWeekday {
    comparison: WeekdayComparisonEnum;
    /** Siempre 7 celdas, de lunes a domingo. */
    days: ISalesWeekdayCell[];
}

/** Parámetros de la consulta; `from` y `to` son YYYY-MM-DD. */
export interface ISalesByWeekdayParams {
    from: string;
    to: string;
    branch_id?: number;
}

/** Valores del formulario de filtros. `branchId` vacío = todas las sucursales. */
export interface ISalesWeekdayFilterValues {
    periodType: SalesPeriodTypeEnum;
    month: string;
    year: string;
    branchId: string;
}

export interface ISalesBranchOption {
    id: number;
    name: string;
}
