import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { stopAgent } from "@library/sessionStarts";

/**
 * Ends the agent's session after the user confirmed it: its current run stops, and the agent starts again only when
 * it is started anew.
 */
export function useSessionEnd() {
    const isPending = ref(false);
    const refusal = ref<string | null>(null);

    function end(agent: AgentOptionData, onFinish: () => void): void {
        if (agent.sessionId === null) {
            return;
        }

        isPending.value = true;
        refusal.value = null;
        router.visit(stopAgent(agent.id), {
            preserveScroll: true,
            onError: (errors) => (refusal.value = Object.values(errors)[0] ?? null),
            onFinish: () => {
                isPending.value = false;
                onFinish();
            },
        });
    }

    return { isPending, refusal, end };
}
