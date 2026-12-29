import { onBeforeUnmount, onMounted } from "vue";
import { usePageSearch } from "@/composables/useShellOverlays";
import { hasCommandKey } from "@shared/hasCommandKey";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

const OPEN_OVERLAY = '[role="dialog"], [role="alertdialog"], [role="menu"]';
const TAKES_ARROWS = "input, textarea, select, pre, [contenteditable], [role='tablist'], [role='listbox']";

/** Whether something lies over the page that takes the keys itself; a menu that was closed stays on the page unseen. */
function isCovered(): boolean {
    return [...document.querySelectorAll(OPEN_OVERLAY)].some((overlay) => overlay.checkVisibility());
}

/** What the keys of a reading page do; each says whether it did something. */
export type ReadingKeys = {
    search?: () => void;
    previous: () => void;
    next: () => void;
    back?: () => void;
};

/**
 * The keys of a reading page: search, the page before and after, and one step back. They stand in the list behind ?.
 */
export function useReadingKeys(keys: ReadingKeys, searchLabel: () => string | null): void {
    const group = translate("core.frontend.shared.shortcuts.this_page");

    usePageSearch(
        () => keys.search?.(),
        () => searchLabel() !== null,
    );
    useShortcuts(
        group,
        [{ keys: ["Ctrl", "K"], does: searchLabel() ?? translate("core.frontend.reading.search") }],
        () => searchLabel() !== null,
    );
    const readingShortcuts = [
        { keys: ["←"], does: translate("core.frontend.reading.previous_page") },
        { keys: ["→"], does: translate("core.frontend.reading.next_page") },
    ];

    if (keys.back !== undefined) {
        readingShortcuts.push(
            { keys: ["Tab"], does: translate("core.frontend.reading.past_the_contents") },
            { keys: ["Esc"], does: translate("core.frontend.reading.one_step_back") },
        );
    }

    useShortcuts(group, readingShortcuts);

    function press(event: KeyboardEvent): void {
        const isTaken = event.defaultPrevented || isCovered();

        if (isTaken || hasCommandKey(event) || event.altKey || event.shiftKey) return;

        if (event.key === "Escape" && keys.back !== undefined) {
            event.preventDefault();
            keys.back();

            return;
        }

        if (event.target instanceof Element && event.target.closest(TAKES_ARROWS) !== null) return;
        if (event.key === "ArrowLeft") keys.previous();
        if (event.key === "ArrowRight") keys.next();
    }

    onMounted(() => window.addEventListener("keydown", press));
    onBeforeUnmount(() => window.removeEventListener("keydown", press));
}
