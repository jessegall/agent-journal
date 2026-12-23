import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import { history as historyRoute } from "@generated/routes/automations";
import type { AutomationHistoryData } from "@generated/types/automation";

/**
 * The history of an automation, read from the server at once and each time its stamp changes. What was read stays until
 * the next one is there.
 */
export function useAutomationHistory(automationId: () => string, stamp: () => string) {
    const history = ref<AutomationHistoryData | null>(null);
    const hasFailed = ref(false);
    const request = useHttp<Record<string, never>, AutomationHistoryData>({});
    let newest = 0;

    async function read(): Promise<void> {
        const requestNumber = ++newest;

        request.cancel();

        const output = await request.get(historyRoute(automationId()).url).catch(() => null);

        if (requestNumber !== newest) return;

        hasFailed.value = output === null;
        history.value = output ?? history.value;
    }

    watch([automationId, stamp], read, { immediate: true });

    onBeforeUnmount(() => {
        newest++;
        request.cancel();
    });

    return { history, hasFailed };
}
