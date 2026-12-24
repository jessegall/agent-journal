import { computed } from "vue";
import { useOpenChats } from "../composables/useOpenChats";

const { windows, open, minimise } = useOpenChats();

/** Whether a chat stands in a window over the page, which then keeps room for it. */
export const hasFloatingChat = computed(() => windows.value.some(({ isMinimised }) => !isMinimised));

/** Opens the chat in a window over the page, or brings the window it has to the front. */
export function openFloatingChat(inboxId: string): void {
    open(inboxId);
}

/** Keeps the chat as a line at the bottom of the page, for a screen without room for both. */
export function openMinimisedChat(inboxId: string): void {
    open(inboxId);
    minimise(inboxId);
}
