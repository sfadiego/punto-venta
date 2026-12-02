import { PLAN_LABELS, SubscriptionPlanEnum } from "@/enums/SubscriptionPlanEnum";
import { ISubscriptionReminderTarget } from "@/models/ISubscription";
import { formatDateLabel } from "@/utils/dateUtils";
import { formatCurrency } from "@/utils/formatCurrency";

/** Días antes del vencimiento desde los que se avisa de la renovación. */
export const SUBSCRIPTION_WARN_DAYS = 7;

const buildWhatsappUrl = (phone: string, message: string): string => {
    const digits = phone.replace(/\D/g, "");
    // Un número de 10 dígitos es nacional: wa.me exige el código de país (México).
    const international = digits.length === 10 ? `52${digits}` : digits;

    return `https://wa.me/${international}?text=${encodeURIComponent(message)}`;
};

/** Por vencer, en gracia o vencida; nunca la membresía indefinida ni un negocio sin suscripción. */
export const needsPaymentReminder = (tenant: ISubscriptionReminderTarget): boolean =>
    tenant.subscription_plan !== SubscriptionPlanEnum.Lifetime &&
    tenant.days_remaining !== null &&
    tenant.days_remaining <= SUBSCRIPTION_WARN_DAYS;

export const isSubscriptionDueSoon = (tenant: ISubscriptionReminderTarget): boolean =>
    needsPaymentReminder(tenant) && (tenant.days_remaining ?? 0) >= 0;

/** Link de WhatsApp con el recordatorio de pago que el SuperAdmin envía a un negocio. */
export const buildPaymentReminderUrl = (tenant: ISubscriptionReminderTarget): string | null => {
    if (!tenant.whatsapp) return null;

    const expiresOn = formatDateLabel(tenant.subscription_expires_at ?? "");
    const plan = tenant.subscription_plan ? ` ${PLAN_LABELS[tenant.subscription_plan].toLowerCase()}` : "";
    const verb = (tenant.days_remaining ?? 0) < 0 ? "venció" : "vence";

    const message = [
        `Hola ${tenant.business_name}, te recordamos que tu suscripción${plan} ${verb} el ${expiresOn}.`,
        tenant.subscription_amount ? `Monto: ${formatCurrency(tenant.subscription_amount)}.` : "",
        "¡Gracias!",
    ].filter(Boolean).join(" ");

    return buildWhatsappUrl(tenant.whatsapp, message);
};

/** Arma el link de WhatsApp para enviar el comprobante de pago de una suscripción.
 * Compartido entre SubscriptionPage (ya logueado, en gracia) y el login bloqueado por
 * suscripción vencida — mismo mensaje en ambos casos. */
export const buildWhatsappRenewalUrl = (businessName: string, phone: string | null | undefined): string | null => {
    if (!phone) return null;

    const message = [
        `Hola, soy ${businessName}.`,
        `Quiero renovar mi suscripción y adjunto mi comprobante de pago.`,
        `Quedo pendiente de confirmación. ¡Gracias!`,
    ].join(" ");

    return buildWhatsappUrl(phone, message);
};
