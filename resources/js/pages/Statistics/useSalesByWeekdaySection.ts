import { useEffect } from "react";
import { usePermissions } from "@/hooks/usePermissions";
import { RoleEnum } from "@/enums/RoleEnum";
import { useSalesWeekdayFilters } from "@/components/salesByWeekday/useSalesWeekdayFilters";
import { useBranchList } from "@/services/useBranchService";
import { useGetBusinessConfig } from "@/services/useBusinessConfigService";
import { useSalesByWeekday } from "@/services/useSalesByWeekdayService";

export const useSalesByWeekdaySection = () => {
    const { formik, params } = useSalesWeekdayFilters();
    const { rolId } = usePermissions();
    const { data: config } = useGetBusinessConfig();
    const { data: branchList = [] } = useBranchList();
    const query = useSalesByWeekday(params);

    const isAdmin = rolId === RoleEnum.Admin;
    // Sin sucursales activas el filtro no tiene nada que elegir.
    const branches = config?.multi_branch_enabled && branchList.length > 0 ? branchList : null;
    // Quien no es Admin y solo tiene una sucursal la ve seleccionada, sin opción "Todas".
    const singleBranchId = !isAdmin && branches?.length === 1 ? String(branches[0].id) : null;

    const { setFieldValue } = formik;
    useEffect(() => {
        if (singleBranchId) setFieldValue("branchId", singleBranchId);
    }, [singleBranchId, setFieldValue]);

    return { filters: formik, query, branches, allowAllBranches: singleBranchId === null };
};
