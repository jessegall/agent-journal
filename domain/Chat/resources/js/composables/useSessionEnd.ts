import { reloadChat } from "../chatReload";
import { useHostProp } from "@library/hostProp";
import { ref } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { stopSession } from "@library/sessionStarts";

/**
 * Ends the agent's session at the generation the page shows, once under a new request id, after the user confirmed
 * it; the bar then follows the stop from the page, and the next message starts the agent again.
 */
export function useSessionEnd() {
    const hostProp = useHostProp();
    const isPending = ref(false);
    const refusal = ref<string | null>(null);

    function end(agent: AgentOptionData, onFinish: () => void): void {
        if (agent.sessionId === null) {
            return;
        }

        isPending.value = true;
        refusal.value = null;
        const requestId = newRequestId();
        keyedPost(
            stopSession.url(agent.id),
            {
                requestId,
                sessionId: agent.sessionId,
                generation: agent.sessionGeneration,
            },
            requestId,
            {
                onAccepted: () => undefined,
                onRefused: (reason) => (refusal.value = reason),
                onUncertain: () => reloadChat(),
                onFinish: () => {
                    isPending.value = false;
                    onFinish();
                },
            },
            [hostProp],
        );
    }

    return { isPending, refusal, end };
}
