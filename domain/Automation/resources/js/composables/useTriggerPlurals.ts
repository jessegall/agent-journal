import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref } from "vue";
import { show as pluralsRoute } from "@generated/routes/automation_trigger_plurals";
import type { TriggerPluralsData } from "@generated/types/automation";
import type { TriggerPluralData } from "@generated/types/core";

/**
 * The forms the words of each field count in, read from the server when a field asks for them.
 */
export function useTriggerPlurals() {
    const plurals = ref<Record<string, TriggerPluralData[]>>({});
    const request = useHttp<Record<string, never>, TriggerPluralsData>({});
    const newest: Record<string, number> = {};

    async function read(field: string, words: string[]): Promise<void> {
        const requestNumber = (newest[field] ?? 0) + 1;

        newest[field] = requestNumber;
        request.cancel();

        const output = await request
            .transform(() => ({ words }))
            .post(pluralsRoute().url)
            .catch(() => null);

        if (output && newest[field] === requestNumber) plurals.value[field] = output.plurals;
    }

    onBeforeUnmount(() => request.cancel());

    return { plurals, read };
}
