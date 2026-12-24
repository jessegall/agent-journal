import { useForm } from "@inertiajs/vue3";
import { computed, nextTick } from "vue";
import type { ChatAutomationData, Limit } from "@generated/types/automation";
import { ONCE } from "../components/chat/automationDraft";
import { sentTrigger, triggerValues } from "../components/chat/triggerValues";

/** An automation as it is saved: its name, when it runs, what it does and how often at most. */
export type AutomationValues = {
    title: string;
    trigger: ReturnType<typeof sentTrigger>;
    limit: Limit;
    action: { key: string; input: Record<string, string> };
};

/** The parts of the page read again once a change is saved. */
const RELOADED = ["automationReader", "automationHistory", "results", "errors"];

/** The automation as it stands, in the shape it is saved in. */
export function savedValues(automation: ChatAutomationData): AutomationValues {
    const trigger = { ...triggerValues(automation.trigger), source: automation.source?.value ?? "" };

    return {
        title: automation.title,
        trigger: sentTrigger(trigger, automation.trigger.repeat ?? ONCE),
        limit: automation.limit,
        action: { key: automation.actionKey, input: { ...automation.actionInput } },
    };
}

/**
 * Saves one value of an automation at a time, with the others as they stand. A change made while another is saved waits for
 * it, so it is sent with the version that one gave.
 */
export function useAutomationChange(automation: () => ChatAutomationData) {
    const form = useForm({});
    const errors = computed<Record<string, string | undefined>>(() => form.errors);
    let waiting: { values: Partial<AutomationValues>; onSaved?: () => void } | null = null;

    function change(values: Partial<AutomationValues>, onSaved?: () => void): void {
        if (form.processing) {
            waiting = { values: { ...waiting?.values, ...values }, onSaved };

            return;
        }

        const { updateHref, version } = automation();

        form.transform(() => ({ ...savedValues(automation()), ...values, version })).post(updateHref, {
            only: RELOADED,
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onSaved?.(),
            onFinish: () => void nextTick(sendWaiting),
        });
    }

    function sendWaiting(): void {
        if (waiting === null) return;

        const { values, onSaved } = waiting;

        waiting = null;
        change(values, onSaved);
    }

    return { change, errors, isSaving: computed(() => form.processing) };
}
