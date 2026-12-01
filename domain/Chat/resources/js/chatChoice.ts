import { router } from "@inertiajs/vue3";
import { agentChat } from "@generated/routes/chat";

/**
 * Opens an agent's chat on its own page.
 */
export function chooseChat(agentId: string): void {
    router.visit(agentChat(agentId));
}
