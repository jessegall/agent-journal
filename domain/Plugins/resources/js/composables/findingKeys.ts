import { onBeforeUnmount, onMounted } from "vue";
import { hasCommandKey } from "@shared/hasCommandKey";

const BUSY_ELEMENTS =
    "[role='dialog'], [role='menu'], [role='listbox'], input, textarea, select, [contenteditable='true']";
const COVERS = "[role='dialog'], [role='menu'], [role='listbox']";
const PRESSED_BY_ENTER = "a, button";

/**
 * Runs the action of a key on the whole page, except while someone types or a menu or a dialog is open. Enter keeps
 * pressing the link or button that has the focus.
 */
export function useFindingKeys(actions: () => Record<string, () => void>): void {
    function press(event: KeyboardEvent): void {
        const target = event.target instanceof Element ? event.target : null;
        const isTaken = event.defaultPrevented || hasCommandKey(event) || event.altKey || event.repeat;
        if (isTaken || target?.closest(BUSY_ELEMENTS)) return;
        if (isCovered()) return;
        if (event.key === "Enter" && target?.closest(PRESSED_BY_ENTER)) return;

        const action = actions()[event.key.length === 1 ? event.key.toLowerCase() : event.key];
        if (action === undefined) return;

        event.preventDefault();
        action();
    }

    onMounted(() => document.addEventListener("keydown", press));
    onBeforeUnmount(() => document.removeEventListener("keydown", press));
}

/** Whether a dialog, a menu or a list stands open over the page. */
function isCovered(): boolean {
    return [...document.querySelectorAll(COVERS)].some((cover) => cover.checkVisibility());
}
