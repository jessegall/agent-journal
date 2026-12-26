import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import type { StartedAgentCallData } from "@generated/types/chat";

/**
 * What a line of a child's work stands for, read from the server. Another line empties it, and an answer that comes
 * after that is dropped.
 */
export function useStartedAgentCall(key: () => string) {
    const call = ref<StartedAgentCallData | null>(null);
    const hasFailed = ref(false);

    let reading = 0;

    watch(key, readAnother, { immediate: true });

    function readAnother(): void {
        call.value = null;
        readCall();
    }

    function readCall(): void {
        const asked = key();
        const ticket = ++reading;

        hasFailed.value = false;

        router.reload({
            only: ["childCalls"],
            data: { call: asked },
            preserveErrors: true,
            preserveUrl: true,
            onSuccess: ({ props }) => {
                if (ticket !== reading) return;

                const calls = (props.childCalls as StartedAgentCallData[] | undefined) ?? [];
                call.value = calls.find((found) => found.key === asked) ?? null;
            },
            onFinish: () => {
                if (ticket !== reading) return;

                hasFailed.value = call.value === null;
            },
        });
    }

    return { call, hasFailed, readCall };
}
