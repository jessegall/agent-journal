import { router } from "@inertiajs/vue3";
import { show as chatPage, startPair } from "@generated/routes/chat";

/**
 * Opens the viewer's chat with an agent on its own page, addressed by its inbox; with no chat yet it is started first,
 * and the start opens it.
 */
export function chooseChat(agent: { id: string; inboxId: string | null }): void {
    if (agent.inboxId !== null) {
        router.visit(chatPage(agent.inboxId));

        return;
    }

    router.post(startPair().url, { agentId: agent.id });
}
