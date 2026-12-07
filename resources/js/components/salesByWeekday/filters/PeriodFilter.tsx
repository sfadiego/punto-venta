import { FormikProps } from "formik";
import { MonthPicker } from "@/components/ui/form/MonthPicker";
import { SalesPeriodTypeEnum } from "@/enums/SalesPeriodTypeEnum";
import { ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { SelectAnalysisYear } from "./SelectAnalysisYear";
import { SelectSalesPeriodType } from "./SelectSalesPeriodType";

interface PeriodFilterProps {
    formik: FormikProps<ISalesWeekdayFilterValues>;
}

export const PeriodFilter = ({ formik }: PeriodFilterProps) => {
    const { values } = formik;

    return (
        <>
            <div className="w-24">
                <SelectSalesPeriodType formik={formik} />
            </div>

            {values.periodType === SalesPeriodTypeEnum.Month && (
                <MonthPicker value={values.month} onChange={(month) => formik.setFieldValue("month", month)} />
            )}

            {values.periodType === SalesPeriodTypeEnum.Year && (
                <div className="w-24">
                    <SelectAnalysisYear formik={formik} />
                </div>
            )}
        </>
    );
};
