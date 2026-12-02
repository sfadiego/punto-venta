import { BusinessTypeEnum, IBusinessFeatures } from "@/enums/BusinessTypeEnum";
import { IconSourceEnum } from "@/enums/IconSourceEnum";
import { SubscriptionPlanEnum } from "@/enums/SubscriptionPlanEnum";

export interface ITenant {
    id: number;
    slug: string;
    activo: boolean;
    is_demo: boolean;
    is_test: boolean;
    business_name: string;
    whatsapp: string | null;
    primary_color: string;
    sidebar_color: string;
    font_color: string;
    label_color: string;
    logo_path: string | null;
    logo_icon: string | null;
    logo_icon_source: IconSourceEnum | null;
    tipo_negocio: BusinessTypeEnum;
    printer_enabled: boolean;
    bluetooth_printing_enabled: boolean;
    purchases_enabled: boolean;
    employees_enabled: boolean;
    stock_enabled: boolean;
    customers_enabled: boolean;
    // Solo lectura: activado exclusivamente desde TenantBranchController::enable,
    // nunca parte del payload de creación/edición del tenant.
    multi_branch_enabled?: boolean;
    features?: IBusinessFeatures;
    users_count?: number;
    active_users_count?: number;
    last_activity_at?: string | null;
    subscription_plan?: string | null;
    subscription_expires_at?: string | null;
    // Solo en el detalle (GET tenant/{id}): la regla vive en BusinessConfigModel::hasCurrentSubscription().
    has_current_subscription?: boolean;
    subscription_amount?: number | null;
    max_users?: number | null;
    effective_max_users?: number;
    plan_default_max_users?: number | null;
    created_at: string;
    updated_at: string;
    deleted_at: string | null;
}

export interface ICreateTenantPayload {
    slug: string;
    is_demo?: boolean;
    is_test?: boolean;
    business_name: string;
    whatsapp?: string;
    primary_color: string;
    sidebar_color: string;
    font_color: string;
    label_color: string;
    tipo_negocio: BusinessTypeEnum;
    admin_nombre: string;
    admin_apellido: string;
    admin_email: string;
    admin_usuario: string;
    admin_password: string;
    plan: SubscriptionPlanEnum;
    is_trial: boolean;
    starts_at: string;
    amount: number | null;
    notes?: string;
}

export interface IUpdateTenantPayload {
    slug: string;
    activo?: boolean;
    is_demo?: boolean;
    is_test?: boolean;
    business_name: string;
    whatsapp?: string;
    primary_color: string;
    sidebar_color: string;
    font_color: string;
    label_color: string;
    logo_icon: string | null;
    tipo_negocio: BusinessTypeEnum;
    printer_enabled: boolean;
    bluetooth_printing_enabled: boolean;
    purchases_enabled: boolean;
    employees_enabled: boolean;
    stock_enabled: boolean;
    customers_enabled: boolean;
    max_users?: number | null;
    subscription_amount?: number | null;
    // Solo al convertir un negocio de pruebas en cliente: su suscripción inicial.
    plan?: SubscriptionPlanEnum;
    is_trial?: boolean;
    starts_at?: string;
    amount?: number | null;
    notes?: string;
}

