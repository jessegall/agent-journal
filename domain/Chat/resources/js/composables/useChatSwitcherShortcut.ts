import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

/** How many chat pages show now, each with a list of chats of its own. */
const chatPages = ref(0);

/**
 * Opens the list of chats with Control or Command and J, from anywhere on a chat page, and lists the shortcut in the
 * keyboard help while the page is mounted. Control or Command and K stay the search of the journal.
 */
export function useChatSwitcherShortcut(open: () => void): void {
    useShortcuts(translate("core.frontend.use_shell_overlays.anywhere"), [
        { keys: ["Ctrl", "J"], does: translate("chat.frontend.composables.use_chat_switcher_shortcut.find_a_chat") },
    ]);

    onMounted(() => chatPages.value++);
    onBeforeUnmount(() => chatPages.value--);

    useKeyPress(open);
}

/**
 * Opens a chat over the page with the same keys, on every page that has no list of chats of its own.
 */
export function useOpenChatShortcut(open: () => void): void {
    const isOn = computed(() => chatPages.value === 0);

    useShortcuts(
        translate("core.frontend.use_shell_overlays.anywhere"),
        [{ keys: ["Ctrl", "J"], does: translate("chat.frontend.open_chat.label") }],
        isOn,
    );

    useKeyPress(() => isOn.value && open());
}

function useKeyPress(open: () => void): void {
    function press(event: KeyboardEvent): void {
        if (hasCommandKey(event) && event.key.toLowerCase() === "j") {
            event.preventDefault();
            open();
        }
    }

    onMounted(() => window.addEventListener("keydown", press));
    onBeforeUnmount(() => window.removeEventListener("keydown", press));
}
