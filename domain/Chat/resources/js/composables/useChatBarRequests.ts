import { ref, watch } from "vue";

/**
 * The asks a chat sends to Home's one chat bar from wherever it shows: New chat and choosing a chat reach the bar's
 * tabs.
 */

const newChatRequests = ref(0);
const chatChoiceRequests = ref<{ agentId: string; sessionId: string | null; count: number } | null>(null);

/**
 * Asks Home's chat bar to choose this agent's chat, so its tabs and the chat window read it together.
 */
export function requestChatChoice(agentId: string, sessionId: string | null): void {
    chatChoiceRequests.value = { agentId, sessionId, count: (chatChoiceRequests.value?.count ?? 0) + 1 };
}

export function onChatChoiceRequest(choose: (agentId: string, sessionId: string | null) => void): void {
    watch(chatChoiceRequests, (request) => {
        if (request !== null) {
            choose(request.agentId, request.sessionId);
        }
    });
}

export function requestNewChat(): void {
    newChatRequests.value++;
}

export function onNewChatRequest(open: () => void): void {
    watch(newChatRequests, open);
}
