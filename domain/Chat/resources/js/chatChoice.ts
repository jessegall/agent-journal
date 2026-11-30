import { router } from "@inertiajs/vue3";
import { agentChat } from "@generated/routes/chat";
import { setWindowFields } from "@library/useWindowQuery";

/**
 * Opens an agent's chat on its own page, at the session named when one is.
 */
export function chooseChat(agentId: string, sessionId: string | null): void {
  setWindowFields("chat.conversation", { session: sessionId ?? undefined, dock: undefined });
  router.visit(agentChat.url({ agent: agentId }));
}
