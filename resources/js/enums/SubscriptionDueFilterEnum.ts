import { SubscriptionStatusEnum } from "@/enums/SubscriptionStatusEnum";

// Filtro solo del listado de SuperAdmin: no es un estado de suscripción del backend.
export enum SubscriptionDueFilterEnum {
    DueSoon = "due_soon",
}

export type SubscriptionListFilter = SubscriptionStatusEnum | SubscriptionDueFilterEnum | "";
