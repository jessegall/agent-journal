import { onBeforeUnmount, onMounted } from "vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

/**
 * Opens the list of chats with Control or Command and J, from anywhere on a chat page, and lists the shortcut in the
 * keyboard help while the page is mounted. Control or Command and K stay the search of the journal.
 */
export function useChatSwitcherShortcut(open: () => void): void {
    useShortcuts(translate("core.frontend.use_shell_overlays.anywhere"), [
        { keys: ["Ctrl", "J"], does: translate("chat.frontend.composables.use_chat_switcher_shortcut.find_a_chat") },
    ]);

    function press(event: KeyboardEvent): void {
        if (hasCommandKey(event) && event.key.toLowerCase() === "j") {
            event.preventDefault();
            open();
        }
    }

    onMounted(() => window.addEventListener("keydown", press));
    onBeforeUnmount(() => window.removeEventListener("keydown", press));
}
