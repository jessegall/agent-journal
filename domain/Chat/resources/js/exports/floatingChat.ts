import { useOpenChats } from "../composables/useOpenChats";

/** Opens the chat in a window over the page, or brings the window it has to the front. */
export function openFloatingChat(inboxId: string): void {
    useOpenChats().open(inboxId);
}
