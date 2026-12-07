import { FormikProps } from "formik";
import { Select } from "@/components/ui/form/Select";
import { ISalesBranchOption, ISalesWeekdayFilterValues } from "@/models/ISalesByWeekday";
import { COMPACT_SELECT_CLASS } from "@/utils/salesByWeekday";

interface SelectSalesBranchProps {
    formik: FormikProps<ISalesWeekdayFilterValues>;
    /** Sucursales que quien usa el componente permite elegir. */
    branches: ISalesBranchOption[];
    /** Muestra "Todas" como opción; false cuando el usuario solo tiene una sucursal. */
    allowAll: boolean;
}

/** Recibe las sucursales por props: SelectBranch consulta con la sesión del cliente y no sirve para SuperAdmin. */
export const SelectSalesBranch = ({ formik, branches, allowAll }: SelectSalesBranchProps) => {
    const options = [
        ...(allowAll ? [{ value: "", label: "Todas las sucursales" }] : []),
        ...branches.map((branch) => ({ value: String(branch.id), label: branch.name })),
    ];

    return (
        <Select<ISalesWeekdayFilterValues>
            name="branchId"
            ariaLabel="Sucursal"
            options={options}
            formik={formik}
            className={COMPACT_SELECT_CLASS}
        />
    );
};
