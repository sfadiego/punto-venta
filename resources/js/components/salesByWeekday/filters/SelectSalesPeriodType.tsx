import { FormikProps } from "formik";
import { Select } from "@/components/ui/form/Select";
import { SalesPeriodTypeEnum } from "@/enums/SalesPeriodTypeEnum";
import { ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { COMPACT_SELECT_CLASS } from "@/utils/salesByWeekday";

const OPTIONS = [
    { value: SalesPeriodTypeEnum.Month, label: "Mes" },
    { value: SalesPeriodTypeEnum.Year, label: "Año" },
];

interface SelectSalesPeriodTypeProps {
    formik: FormikProps<ISalesWeekdayFilterValues>;
}

export const SelectSalesPeriodType = ({ formik }: SelectSalesPeriodTypeProps) => (
    <Select<ISalesWeekdayFilterValues> name="periodType" ariaLabel="Periodo" options={OPTIONS} formik={formik} className={COMPACT_SELECT_CLASS} />
);
