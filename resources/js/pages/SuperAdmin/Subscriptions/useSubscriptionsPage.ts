import { useState } from "react";
import { SubscriptionStatusEnum } from "@/enums/SubscriptionStatusEnum";
import { TenantDemoFilterEnum } from "@/enums/TenantDemoFilterEnum";
import { filterToFlags } from "@/utils/tenantFilters";
import { ITenantWithSubscription } from "@/models/ISubscription";
import { useListSubscriptions } from "@/services/useSubscriptionService";
import { SubscriptionDueFilterEnum, SubscriptionListFilter } from "@/enums/SubscriptionDueFilterEnum";
import { isSubscriptionDueSoon } from "@/utils/subscriptionRenewal";

export const useSubscriptionsPage = () => {
    const [statusFilter, setStatusFilter] = useState<SubscriptionListFilter>("");
    const [demoFilter, setDemoFilter] = useState<TenantDemoFilterEnum>(TenantDemoFilterEnum.All);
    const [selectedTenant, setSelectedTenant] = useState<ITenantWithSubscription | null>(null);
    const [historyTenant, setHistoryTenant] = useState<ITenantWithSubscription | null>(null);

    const { data = [], isLoading, isFetching } = useListSubscriptions(
        statusFilter && statusFilter !== SubscriptionDueFilterEnum.DueSoon ? statusFilter : undefined,
        filterToFlags(demoFilter).isDemo,
    );

    // Dataset fijo de clientes reales, independiente del filtro de listado activo —
    // los widgets de resumen nunca deben verse afectados por el filtro (ej. al ver "Demo").
    const { data: realTenants = [] } = useListSubscriptions(undefined, false);

    const filtered = statusFilter
        ? data.filter((t) => statusFilter === SubscriptionDueFilterEnum.DueSoon
            ? isSubscriptionDueSoon(t)
            : t.subscription_status === statusFilter)
        : data;

    const openModal  = (tenant: ITenantWithSubscription) => setSelectedTenant(tenant);
    const closeModal = () => setSelectedTenant(null);

    const openHistory  = (tenant: ITenantWithSubscription) => setHistoryTenant(tenant);
    const closeHistory = () => setHistoryTenant(null);

    const summary = {
        total:   realTenants.length,
        active:  realTenants.filter((t) => t.subscription_status === SubscriptionStatusEnum.Active).length,
        expired: realTenants.filter((t) => t.subscription_status === SubscriptionStatusEnum.Expired).length,
        grace:   realTenants.filter((t) => t.subscription_status === SubscriptionStatusEnum.Grace).length,
    };

    return {
        filtered, isLoading, isFetching, statusFilter, setStatusFilter,
        demoFilter, setDemoFilter,
        selectedTenant, openModal, closeModal,
        historyTenant, openHistory, closeHistory,
        summary,
    };
};
