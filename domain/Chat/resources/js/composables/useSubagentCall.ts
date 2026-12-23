import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import type { SubagentCallData } from "@generated/types/chat";

/**
 * What a line of a subagent's work stands for, read from the server once it is wanted. Another line empties it, and an
 * answer that comes after that is dropped.
 */
export function useSubagentCall(key: () => string, isWanted: () => boolean) {
    const call = ref<SubagentCallData | null>(null);
    const isReading = ref(false);
    const hasFailed = ref(false);

    let reading = 0;

    watch(key, forget);
    watch([key, isWanted], readWhenWanted, { immediate: true });

    function forget(): void {
        reading++;
        call.value = null;
        isReading.value = false;
        hasFailed.value = false;
    }

    function readWhenWanted(): void {
        if (isWanted() && call.value === null && !isReading.value) readCall();
    }

    function readCall(): void {
        const asked = key();
        const ticket = ++reading;

        isReading.value = true;
        hasFailed.value = false;

        router.reload({
            only: ["subagentCalls"],
            data: { call: asked },
            preserveErrors: true,
            preserveUrl: true,
            onSuccess: ({ props }) => {
                if (ticket !== reading) return;

                const calls = (props.subagentCalls as SubagentCallData[] | undefined) ?? [];
                call.value = calls.find((found) => found.key === asked) ?? null;
            },
            onFinish: () => {
                if (ticket !== reading) return;

                isReading.value = false;
                hasFailed.value = call.value === null;
            },
        });
    }

    return { call, isReading, hasFailed, readCall };
}
