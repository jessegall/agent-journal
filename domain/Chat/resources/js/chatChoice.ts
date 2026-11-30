import { router } from "@inertiajs/vue3";
import { isWindowShown, setWindowFields } from "@library/useWindowQuery";

const HOME_CHAT_PROP = "window_chat_conversation";

/**
 * Selects the agent in Home's bar and updates the conversation if the preview is visible.
 */
export function chooseHomeChat(bar: string, agentId: string, sessionId: string | null): void {
  setWindowFields("chat.conversation", {
    agent: agentId,
    session: sessionId ?? undefined,
    inbox: undefined,
    read: undefined,
    dock: undefined,
  });
  const only = isWindowShown(HOME_CHAT_PROP) ? [HOME_CHAT_PROP, bar] : [bar];
  router.reload({ only });
}

/**
 * Selects the conversation on its full address.
 */
export function chooseChat(agentId: string, sessionId: string | null): void {
  setWindowFields("chat.conversation", {
    agent: agentId,
    session: sessionId ?? undefined,
    inbox: undefined,
    read: undefined,
    dock: undefined,
  });
  router.reload({ only: ["page"] });
}
