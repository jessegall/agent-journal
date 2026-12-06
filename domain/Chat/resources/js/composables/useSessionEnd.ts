import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { computed, ref } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { stopAgent } from "@shared/sessionStarts";

/**
 * Ends the agent's session after the user confirmed it: its current run stops, and the agent starts again only when
 * it is started anew.
 */
export function useSessionEnd() {
    const { form, send, retry, uncertain, checkingReceipt } = useKeyedForm();
    const refusal = ref<string | null>(null);
    let lastStop: { session: string; key: string } | undefined;

    function end(agent: AgentOptionData, onFinish: () => void): void {
        if (agent.sessionId === null || form.processing) {
            return;
        }

        if (lastStop?.session === agent.sessionId && uncertain.value !== undefined) {
            void retry().then(() => {
                if (form.errors.command !== undefined) refusal.value = form.errors.command;
            });

            return;
        }

        if (lastStop?.session !== agent.sessionId) {
            lastStop = { session: agent.sessionId, key: newRequestId() };
        }

        refusal.value = null;
        send(stopAgent(agent.id), {}, lastStop.key, {
            onAccepted: () => {
                lastStop = undefined;
                refusal.value = null;
            },
            onRefused: (reason) => {
                lastStop = undefined;
                refusal.value = reason;
            },
            onUncertain: () => (refusal.value = "Could not confirm the end of the session."),
            onFinish,
        });
    }

    return { isPending: computed(() => form.processing || checkingReceipt.value), refusal, end };
}
