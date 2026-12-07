import { SalesWeekdayAnalysis } from "@/components/salesByWeekday/SalesWeekdayAnalysis";
import { useTenantSalesAnalysisSection } from "./useTenantSalesAnalysisSection";

interface TenantSalesAnalysisSectionProps {
    tenantId: number;
    multiBranchEnabled: boolean;
}

export const TenantSalesAnalysisSection = ({ tenantId, multiBranchEnabled }: TenantSalesAnalysisSectionProps) => {
    const { filters, query, branches } = useTenantSalesAnalysisSection(tenantId, multiBranchEnabled);

    return <SalesWeekdayAnalysis filters={filters} query={query} branches={branches} allowAllBranches />;
};
