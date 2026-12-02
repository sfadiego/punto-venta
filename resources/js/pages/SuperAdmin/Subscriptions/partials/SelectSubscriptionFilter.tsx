import { SelectStatusKindFilter } from "@/components/SuperAdmin/SelectStatusKindFilter";
import { SubscriptionStatusEnum } from "@/enums/SubscriptionStatusEnum";
import { TenantDemoFilterEnum } from "@/enums/TenantDemoFilterEnum";
import { SubscriptionDueFilterEnum, SubscriptionListFilter } from "@/enums/SubscriptionDueFilterEnum";

const STATUS_FILTERS: { label: string; value: SubscriptionListFilter }[] = [
    { label: "Todos",             value: "" },
    { label: "Activos",           value: SubscriptionStatusEnum.Active },
    { label: "Por vencer",        value: SubscriptionDueFilterEnum.DueSoon },
    { label: "Vencidos",          value: SubscriptionStatusEnum.Expired },
    { label: "Período de gracia", value: SubscriptionStatusEnum.Grace },
];

// Los negocios de pruebas no llevan suscripción, por eso aquí solo existe el filtro Demo.
const KIND_FILTERS: { label: string; value: TenantDemoFilterEnum }[] = [
    { label: "Demo", value: TenantDemoFilterEnum.Demo },
];

interface SelectSubscriptionFilterProps {
    statusFilter: SubscriptionListFilter;
    demoFilter: TenantDemoFilterEnum;
    onStatusFilterChange: (value: SubscriptionListFilter) => void;
    onDemoFilterChange: (value: TenantDemoFilterEnum) => void;
    className?: string;
}

export const SelectSubscriptionFilter = ({
    statusFilter,
    demoFilter,
    onStatusFilterChange,
    onDemoFilterChange,
    className,
}: SelectSubscriptionFilterProps) => (
    <SelectStatusKindFilter
        statusOptions={STATUS_FILTERS}
        kindOptions={KIND_FILTERS}
        status={statusFilter}
        kind={demoFilter}
        resetStatus=""
        onStatusChange={onStatusFilterChange}
        onKindChange={onDemoFilterChange}
        className={className}
    />
);
