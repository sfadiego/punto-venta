import { useEffect, useRef } from "react";
import { useFormik, FormikProps } from "formik";
import * as Yup from "yup";
import { useNavigate } from "react-router-dom";
import { toast } from "react-toastify";
import { useCreateTenant, useUpdateTenant, useGetTenant } from "@/services/useSuperAdminService";
import { SuperAdminRoutes } from "@/enums/RoutesEnum";
import { BusinessTypeEnum } from "@/enums/BusinessTypeEnum";
import { SubscriptionPlanEnum } from "@/enums/SubscriptionPlanEnum";
import { logUnexpectedError } from "@/plugins/logger.plugin";
import { getUserFacingErrorMessage } from "@/utils/axiosError";
import { buildAdminEmail } from "@/utils/adminEmail";
import { localDateString } from "@/utils/dateUtils";
import { CONTACT_PHONE_REGEX } from "@/utils/phoneUtils";

export interface TenantFormValues {
    slug: string;
    is_demo: boolean;
    is_test: boolean;
    business_name: string;
    whatsapp: string;
    primary_color: string;
    sidebar_color: string;
    font_color: string;
    label_color: string;
    logo_icon: string;
    tipo_negocio: BusinessTypeEnum;
    printer_enabled: boolean;
    bluetooth_printing_enabled: boolean;
    purchases_enabled: boolean;
    employees_enabled: boolean;
    stock_enabled: boolean;
    customers_enabled: boolean;
    max_users: number | null;
    subscription_amount: number | null;
    admin_nombre: string;
    admin_apellido: string;
    admin_email: string;
    admin_usuario: string;
    admin_password: string;
    plan: SubscriptionPlanEnum;
    is_trial: boolean;
    starts_at: string;
    amount: number | null;
    notes: string;
}

export type TenantFormik = FormikProps<TenantFormValues>;

const COLOR_DEFAULTS = {
    primary_color: "#F59E0B",
    sidebar_color: "#1C1917",
    font_color:    "#FFFFFF",
    label_color:   "#1C1917",
};

const baseSchema = {
    slug:          Yup.string().required("Requerido").matches(/^[a-z0-9-]+$/, "Solo letras, números y guiones").max(255, "Máximo 255 caracteres"),
    business_name: Yup.string().required("Requerido").max(100, "Máximo 100 caracteres"),
    whatsapp:      Yup.string().max(30, "Máximo 30 caracteres").matches(CONTACT_PHONE_REGEX, { message: "Número inválido (ej: +52 312 000 0000)", excludeEmptyString: true }),
    primary_color: Yup.string().required("Requerido"),
    sidebar_color: Yup.string().required("Requerido"),
    font_color:    Yup.string().required("Requerido"),
    label_color:   Yup.string().required("Requerido"),
    tipo_negocio:  Yup.string().oneOf(Object.values(BusinessTypeEnum)).required("Requerido"),
    max_users:     Yup.number().nullable().min(1, "Mínimo 1").max(999, "Máximo 999"),
    subscription_amount: Yup.number().nullable().min(0, "No puede ser negativo"),
};

// Datos de la suscripción inicial: se piden al crear un cliente y al convertir un negocio de pruebas en cliente.
const subscriptionStartSchema = {
    plan:           Yup.string().oneOf(Object.values(SubscriptionPlanEnum)).required("Requerido"),
    starts_at:      Yup.string().required("Requerido"),
    notes:          Yup.string().max(250, "Máximo 250 caracteres"),
    amount:         Yup.number().nullable().when("is_trial", {
        is: false,
        then: (schema) => schema.required("Requerido").min(0, "No puede ser negativo"),
    }),
};

const createSchema = Yup.object({
    ...baseSchema,
    admin_nombre:   Yup.string().required("Requerido").max(100, "Máximo 100 caracteres"),
    admin_apellido: Yup.string().required("Requerido").max(100, "Máximo 100 caracteres"),
    admin_email:    Yup.string().email("Email inválido").required("Requerido"),
    admin_usuario:  Yup.string().required("Requerido").max(255, "Máximo 255 caracteres"),
    admin_password: Yup.string().min(6, "Mínimo 6 caracteres").required("Requerido"),
    ...subscriptionStartSchema,
});

const editSchema = Yup.object({ ...baseSchema, ...subscriptionStartSchema });

export const useTenantForm = (tenantId?: number) => {
    const navigate = useNavigate();
    const isEdit = !!tenantId;

    const { data: tenant } = useGetTenant(tenantId ?? 0);

    const createMutation = useCreateTenant();
    const updateMutation = useUpdateTenant();

    const formik = useFormik({
        enableReinitialize: true,
        initialValues: {
            slug:             tenant?.slug ?? "",
            is_demo:          tenant?.is_demo ?? false,
            is_test:          tenant?.is_test ?? false,
            business_name:    tenant?.business_name ?? "",
            whatsapp:         tenant?.whatsapp ?? "",
            primary_color:    tenant?.primary_color ?? COLOR_DEFAULTS.primary_color,
            sidebar_color:    tenant?.sidebar_color ?? COLOR_DEFAULTS.sidebar_color,
            font_color:       tenant?.font_color ?? COLOR_DEFAULTS.font_color,
            label_color:      tenant?.label_color ?? COLOR_DEFAULTS.label_color,
            logo_icon:        tenant?.logo_icon ?? "",
            tipo_negocio:     tenant?.tipo_negocio ?? BusinessTypeEnum.Restaurante,
            printer_enabled:  tenant?.printer_enabled ?? false,
            bluetooth_printing_enabled: tenant?.bluetooth_printing_enabled ?? false,
            purchases_enabled: tenant?.purchases_enabled ?? false,
            employees_enabled: tenant?.employees_enabled ?? false,
            stock_enabled:    tenant?.stock_enabled ?? false,
            customers_enabled: tenant?.customers_enabled ?? false,
            max_users:        tenant?.max_users ?? null,
            subscription_amount: tenant?.subscription_amount ?? null,
            admin_nombre:     "",
            admin_apellido:   "",
            admin_email:      "",
            admin_usuario:    "",
            admin_password:   "",
            plan:             SubscriptionPlanEnum.Monthly,
            is_trial:         true,
            starts_at:        localDateString(),
            amount:           null as number | null,
            notes:            "",
        },
        validationSchema: isEdit ? editSchema : createSchema,
        onSubmit: async (values, helpers) => {
            try {
                if (isEdit) {
                    await updateMutation.mutateAsync({
                        id: tenantId,
                        data: {
                            ...values,
                            logo_icon:       values.logo_icon || null,
                            printer_enabled: values.printer_enabled,
                            max_users:       values.max_users ? Number(values.max_users) : null,
                            subscription_amount: values.subscription_amount !== null ? Number(values.subscription_amount) : null,
                            amount:          values.is_trial || values.amount === null ? null : Number(values.amount),
                        },
                    });
                    toast.success("Cliente actualizado.");
                } else {
                    await createMutation.mutateAsync({ ...values, amount: values.is_trial || values.amount === null ? null : Number(values.amount) });
                    toast.success("Cliente creado correctamente.");
                }
                navigate(SuperAdminRoutes.Tenants);
            } catch (err: unknown) {
                logUnexpectedError(err, "useTenantForm.onSubmit");
                toast.error(getUserFacingErrorMessage(err, "Error al guardar."));
                helpers.setSubmitting(false);
            }
        },
    });

    // Al crear, el correo del admin sigue al slug mientras no se haya editado a mano
    // (vacío o igual al sugerido del slug anterior).
    const previousSlug = useRef("");
    useEffect(() => {
        if (isEdit) return;
        const current = formik.values.admin_email;
        if (current === "" || current === buildAdminEmail(previousSlug.current)) {
            formik.setFieldValue("admin_email", buildAdminEmail(formik.values.slug));
        }
        previousSlug.current = formik.values.slug;
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [formik.values.slug, isEdit]);

    const handleSyncAdminEmail = () => {
        formik.setFieldValue("admin_email", buildAdminEmail(formik.values.slug));
    };

    const handleResetColors = () => {
        const { primary_color, sidebar_color, font_color, label_color } = formik.values;
        const alreadyDefault =
            primary_color === COLOR_DEFAULTS.primary_color &&
            sidebar_color === COLOR_DEFAULTS.sidebar_color &&
            font_color.toUpperCase()    === COLOR_DEFAULTS.font_color &&
            label_color.toUpperCase()   === COLOR_DEFAULTS.label_color;

        if (alreadyDefault) {
            toast.info("Los colores ya son los valores por defecto");
            return;
        }

        formik.setFieldValue("primary_color", COLOR_DEFAULTS.primary_color);
        formik.setFieldValue("sidebar_color", COLOR_DEFAULTS.sidebar_color);
        formik.setFieldValue("font_color",    COLOR_DEFAULTS.font_color);
        formik.setFieldValue("label_color",   COLOR_DEFAULTS.label_color);
    };

    // Un negocio de pruebas no tiene suscripción: al dejar de serlo hay que registrar la inicial,
    // salvo que ya conserve una vigente (misma regla que TenantUpdateRequest::needsInitialSubscription).
    const needsInitialSubscription =
        isEdit &&
        !!tenant?.is_test &&
        !formik.values.is_test &&
        !tenant.has_current_subscription;

    // "Limpiar datos demo" aplica a los clientes demo y a los negocios de pruebas.
    const showDangerZone = !!tenant?.is_demo || !!tenant?.is_test;

    return { formik, isEdit, tenant, needsInitialSubscription, showDangerZone, handleResetColors, handleSyncAdminEmail };
};
