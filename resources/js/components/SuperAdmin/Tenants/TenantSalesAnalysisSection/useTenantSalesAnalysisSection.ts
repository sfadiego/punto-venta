import { useSalesWeekdayFilters } from "@/components/salesByWeekday/useSalesWeekdayFilters";
import { useSuperAdminSalesByWeekday } from "@/services/useSalesByWeekdayService";
import { useListTenantBranches } from "@/services/useTenantBranchService";

export const useTenantSalesAnalysisSection = (tenantId: number, multiBranchEnabled: boolean) => {
    const { formik, params } = useSalesWeekdayFilters();
    const query = useSuperAdminSalesByWeekday(tenantId, params);
    const { data: branchList = [] } = useListTenantBranches(multiBranchEnabled ? tenantId : 0);

    return { filters: formik, query, branches: multiBranchEnabled && branchList.length > 0 ? branchList : null };
};
