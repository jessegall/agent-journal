import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import type { SubagentCallData } from "@generated/types/chat";

/**
 * What a line of a subagent's work stands for, read from the server once it is wanted.
 */
export function useSubagentCall(key: () => string, isWanted: () => boolean) {
    const call = ref<SubagentCallData | null>(null);
    const isReading = ref(false);
    const hasFailed = ref(false);

    watch(isWanted, readWhenWanted, { immediate: true });

    function readWhenWanted(): void {
        if (isWanted() && call.value === null && !isReading.value) readCall();
    }

    function readCall(): void {
        const asked = key();

        isReading.value = true;
        hasFailed.value = false;

        router.reload({
            only: ["subagentCalls"],
            data: { call: asked },
            preserveErrors: true,
            preserveUrl: true,
            onSuccess: ({ props }) => {
                const calls = (props.subagentCalls as SubagentCallData[] | undefined) ?? [];
                call.value = calls.find((found) => found.key === asked) ?? null;
            },
            onFinish: () => {
                isReading.value = false;
                hasFailed.value = call.value === null;
            },
        });
    }

    return { call, isReading, hasFailed, readCall };
}
