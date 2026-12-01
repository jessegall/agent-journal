import type { ReloadOptions } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";

/**
 * The request header that names where the dock's next page starts; the chat's request reads it by the same name.
 */
export const CHAT_DOCK_HEADER = "X-Journal-Chat-Dock";

type ChatReloadOptions = Omit<ReloadOptions, "only" | "headers">;

/**
 * Reads the chat page's chat prop again, and nothing else.
 */
export function reloadChat(options: ChatReloadOptions = {}): void {
    router.reload({ only: ["chat"], ...options });
}

/**
 * Reads the chat again with the dock's next page, starting at the token the last page ended on.
 */
export function loadMoreOfDock(token: string): void {
    router.reload({ only: ["chat"], headers: { [CHAT_DOCK_HEADER]: token } });
}
