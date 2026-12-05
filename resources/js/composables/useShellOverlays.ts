import { onBeforeUnmount, onMounted, ref } from "vue";

const isPaletteOpen = ref(false);
const isHelpOpen = ref(false);
const isSearchOpen = ref(false);
const isProblemsOpen = ref(false);
const canOpenProblems = ref(false);

const FIELD = 'input, textarea, select, [contenteditable=""], [contenteditable="true"]';

/**
 * Whether the search palette, the command palette and the keyboard help are open, and whether problems may open. They
 * are the shell's, so the topbar buttons, the shortcuts and the dialogs share this state; one of them is open at a time.
 */
export function useShellOverlays() {
    return { isPaletteOpen, isHelpOpen, isSearchOpen, isProblemsOpen, canOpenProblems };
}

/**
 * The shortcuts that open them, for the shell to keep while it is mounted: Control or Command with K opens the command
 * palette, a question mark outside a field opens the help, and for the owner Alt, Shift and I outside a field opens or
 * closes problems. A shortcut never opens a second dialog over an open one.
 */
export function useShellShortcuts(): void {
    function press(event: KeyboardEvent): void {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
            event.preventDefault();

            if (!isSearchOpen.value && !isHelpOpen.value) {
                isPaletteOpen.value = true;
            }

            return;
        }

        const requestsForHelp = event.key === "?" && !event.ctrlKey && !event.metaKey;
        const isTypingInField = event.target instanceof Element && event.target.closest(FIELD) !== null;
        const togglesProblems = event.altKey && event.shiftKey && event.code === "KeyI";

        if (togglesProblems && !isTypingInField && canOpenProblems.value) {
            event.preventDefault();
            isProblemsOpen.value = !isProblemsOpen.value;

            return;
        }

        if (requestsForHelp && !isTypingInField) {
            event.preventDefault();
            isHelpOpen.value = true;
        }
    }

    onMounted(() => window.addEventListener("keydown", press));
    onBeforeUnmount(() => window.removeEventListener("keydown", press));
}
