import { ref, watch } from "vue";

/**
 * The asks a chat sends to Home's one chat bar from wherever it shows: New chat and choosing a chat reach the bar's
 * tabs.
 */

const newChatAsks = ref(0);
const chatChoiceAsks = ref<{ agentId: string; sessionId: string | null; count: number } | null>(null);

/**
 * Asks Home's chat bar to choose this agent's chat, so its tabs and the chat window read it together.
 */
export function requestChatChoice(agentId: string, sessionId: string | null): void {
    chatChoiceAsks.value = { agentId, sessionId, count: (chatChoiceAsks.value?.count ?? 0) + 1 };
}

export function onChatChoiceRequest(choose: (agentId: string, sessionId: string | null) => void): void {
    watch(chatChoiceAsks, (ask) => {
        if (ask !== null) {
            choose(ask.agentId, ask.sessionId);
        }
    });
}

export function requestNewChat(): void {
    newChatAsks.value++;
}

export function onNewChatRequest(open: () => void): void {
    watch(newChatAsks, open);
}
