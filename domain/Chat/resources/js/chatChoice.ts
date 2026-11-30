import { router } from "@inertiajs/vue3";
import { agentChat } from "@generated/routes/chat";
import { setWindowFields } from "@library/useWindowQuery";

/**
 * The key the chat's own fields (the session, the dock's next page, a column's read) travel under in the request
 * headers; the chat's request reads them by the same key.
 */
export const CHAT_STATE_KEY = "chat.conversation";

/**
 * Opens an agent's chat on its own page, at the session named when one is.
 */
export function chooseChat(agentId: string, sessionId: string | null): void {
  setWindowFields(CHAT_STATE_KEY, { session: sessionId ?? undefined, dock: undefined });
  router.visit(agentChat(agentId));
}
