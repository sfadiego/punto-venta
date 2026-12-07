import { FormikProps } from "formik";
import { Select } from "@/components/ui/form/Select";
import { ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { COMPACT_SELECT_CLASS } from "@/utils/salesByWeekday";

// Año actual y 4 anteriores, igual que MonthPicker.
const currentYear = new Date().getFullYear();
const OPTIONS = Array.from({ length: 5 }, (_, i) => String(currentYear - i)).map((year) => ({
    value: year,
    label: year,
}));

interface SelectAnalysisYearProps {
    formik: FormikProps<ISalesWeekdayFilterValues>;
}

export const SelectAnalysisYear = ({ formik }: SelectAnalysisYearProps) => (
    <Select<ISalesWeekdayFilterValues> name="year" ariaLabel="Año" options={OPTIONS} formik={formik} className={COMPACT_SELECT_CLASS} />
);
