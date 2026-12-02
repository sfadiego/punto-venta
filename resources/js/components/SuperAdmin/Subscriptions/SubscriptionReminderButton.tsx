import { MessageCircle } from "lucide-react";
import { ISubscriptionReminderTarget } from "@/models/ISubscription";
import { buildPaymentReminderUrl, needsPaymentReminder } from "@/utils/subscriptionRenewal";

const BASE_CLASS = "flex items-center gap-1.5 text-xs font-medium px-2.5 py-1.5 rounded-lg whitespace-nowrap";

interface SubscriptionReminderButtonProps {
    tenant: ISubscriptionReminderTarget;
}

export const SubscriptionReminderButton = ({ tenant }: SubscriptionReminderButtonProps) => {
    if (!needsPaymentReminder(tenant)) return null;

    const url = buildPaymentReminderUrl(tenant);

    if (!url) {
        return (
            <span className={`${BASE_CLASS} text-slate-400 cursor-not-allowed`} title="Captura el WhatsApp en los datos del negocio">
                <MessageCircle size={13} />
                Sin WhatsApp
            </span>
        );
    }

    return (
        <a
            href={url}
            target="_blank"
            rel="noopener noreferrer"
            className={`${BASE_CLASS} text-emerald-600 hover:text-emerald-800 hover:bg-emerald-50 transition-colors`}
        >
            <MessageCircle size={13} />
            Recordar
        </a>
    );
};
