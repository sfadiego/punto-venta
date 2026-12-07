import { useFormik } from "formik";
import { SalesPeriodTypeEnum } from "@/enums/SalesPeriodTypeEnum";
import { ISalesByWeekdayParams, ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { currentMonthString } from "@/utils/dateUtils";
import { resolvePeriodRange } from "@/utils/salesByWeekday";

/**
 * Estado de los filtros del análisis (mes o año, y sucursal), común al panel del cliente y al de
 * SuperAdmin. Mes y año siempre forman un periodo válido, así que no hay validación.
 */
export const useSalesWeekdayFilters = () => {
    const formik = useFormik<ISalesWeekdayFilterValues>({
        initialValues: {
            periodType: SalesPeriodTypeEnum.Month,
            month: currentMonthString(),
            year: String(new Date().getFullYear()),
            branchId: "",
        },
        onSubmit: () => {},
    });

    const { values } = formik;

    const params: ISalesByWeekdayParams = {
        ...resolvePeriodRange(values),
        ...(values.branchId ? { branch_id: Number(values.branchId) } : {}),
    };

    return { formik, params };
};
