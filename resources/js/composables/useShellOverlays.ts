import { onBeforeUnmount, onMounted, ref } from "vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

const isHelpOpen = ref(false);
const isSearchOpen = ref(false);

const FIELD = 'input, textarea, select, [contenteditable=""], [contenteditable="true"]';

/**
 * Whether the search palette and the keyboard help are open. They
 * are the shell's, so the topbar buttons, the shortcuts and the dialogs share this state; one of them is open at a time.
 */
export function useShellOverlays() {
    return { isHelpOpen, isSearchOpen };
}

/**
 * The shortcuts that open them, for the shell to keep while it is mounted: Control or Command with K opens the search
 * palette and a question mark outside a field opens the help. A shortcut never opens a second dialog over an open one.
 * Each is declared for the help as it is handled.
 */
export function useShellShortcuts(): void {
    useShortcuts(translate("core.frontend.use_shell_overlays.anywhere"), [
        { keys: ["Ctrl", "K"], does: translate("core.frontend.use_shell_overlays.every_command_page_and") },
        { keys: ["?"], does: translate("core.frontend.use_shell_overlays.open_this_help") },
    ]);

    function press(event: KeyboardEvent): void {
        if (hasCommandKey(event) && event.key.toLowerCase() === "k") {
            event.preventDefault();

            if (!isHelpOpen.value) {
                isSearchOpen.value = true;
            }

            return;
        }

        const requestsForHelp = event.key === "?" && !hasCommandKey(event);
        const isTypingInField = event.target instanceof Element && event.target.closest(FIELD) !== null;

        if (requestsForHelp && !isTypingInField) {
            event.preventDefault();
            isHelpOpen.value = true;
        }
    }

    onMounted(() => window.addEventListener("keydown", press));
    onBeforeUnmount(() => window.removeEventListener("keydown", press));
}
