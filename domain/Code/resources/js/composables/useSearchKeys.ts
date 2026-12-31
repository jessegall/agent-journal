import { onBeforeUnmount, onMounted } from "vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";

/** How long after one tap of Shift the second one still counts. */
const TWO_TAPS_MILLISECONDS = 400;

const FIELD = 'input, textarea, select, [contenteditable=""], [contenteditable="true"]';

export type SearchTab = "all" | "files" | "actions" | "text";

/**
 * The keys that open the search window: Shift twice for everything, Command or Control with Shift and O for files and with
 * A for actions, and with F for text. A field outside the code, such as the chat's, keeps its keys.
 */
export function useSearchKeys(open: (tab: SearchTab) => void): void {
    const group = translate("core.frontend.shared.shortcuts.this_page");

    useShortcuts(group, [
        { keys: ["Shift", "Shift"], does: translate("code.frontend.search.label") },
        { keys: ["Ctrl", "Shift", "O"], does: translate("code.frontend.search.go_to_file") },
        { keys: ["Ctrl", "Shift", "A"], does: translate("code.frontend.search.actions") },
        { keys: ["Ctrl", "Shift", "F"], does: translate("code.frontend.search.find_in_files") },
    ]);

    let tappedAt = 0;
    let isAlone = false;

    function isElsewhere(event: KeyboardEvent): boolean {
        const target = event.target instanceof Element ? event.target : null;

        return target?.closest(FIELD) != null && target.closest(".cm-editor") === null;
    }

    function press(event: KeyboardEvent): void {
        isAlone = event.key === "Shift" && !event.repeat && !hasCommandKey(event) && !event.altKey;

        if (!isAlone) tappedAt = 0;

        if (!hasCommandKey(event) || !event.shiftKey || isElsewhere(event)) return;

        const tab = ({ o: "files", a: "actions", f: "text" } as const)[event.key.toLowerCase() as "o" | "a" | "f"];

        if (tab === undefined) return;

        event.preventDefault();
        open(tab);
    }

    function release(event: KeyboardEvent): void {
        if (event.key !== "Shift" || !isAlone || isElsewhere(event)) return;

        const now = event.timeStamp;

        if (tappedAt > 0 && now - tappedAt <= TWO_TAPS_MILLISECONDS) {
            tappedAt = 0;
            open("all");
        } else {
            tappedAt = now;
        }
    }

    onMounted(() => {
        window.addEventListener("keydown", press, true);
        window.addEventListener("keyup", release, true);
    });
    onBeforeUnmount(() => {
        window.removeEventListener("keydown", press, true);
        window.removeEventListener("keyup", release, true);
    });
}
