import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref } from "vue";
import { show as choicesRoute } from "@generated/routes/automation_choices";
import type { ChatAutomationChoicesData } from "@generated/types/automation";

/**
 * What the form of an automation lets someone choose from in its chat, read from the server once the form opens.
 */
export function useAutomationChoices(place: () => string) {
    const choices = ref<ChatAutomationChoicesData | null>(null);
    const hasFailed = ref(false);
    const request = useHttp<Record<string, never>, ChatAutomationChoicesData>({});
    let hasLeft = false;

    async function read(): Promise<void> {
        hasFailed.value = false;

        const output = await request
            .transform(() => ({ place: place() }))
            .post(choicesRoute().url)
            .catch(() => null);

        if (hasLeft) return;

        hasFailed.value = output === null;
        choices.value = output;
    }

    void read();

    onBeforeUnmount(() => {
        hasLeft = true;
        request.cancel();
    });

    return { choices, hasFailed, read };
}
