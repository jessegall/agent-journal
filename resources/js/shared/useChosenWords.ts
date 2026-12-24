import { onBeforeUnmount, onMounted, shallowRef, type Ref } from "vue";

/** How long a choice of words stands still before it counts, in milliseconds. */
const STILL_MILLISECONDS = 100;

/**
 * The words chosen in a text with the mouse, touch or the keyboard: once the choice stands still and nothing is pressed,
 * and none while it is empty or runs outside the text. The caller says in which text the choice stands.
 */
export function useChosenWords(textOf: (range: Range) => HTMLElement | null): {
    chosen: Readonly<Ref<Range | null>>;
    /** The chosen words as they stand on the page, each block on a line of its own. */
    words: Readonly<Ref<string>>;
    letGo: () => void;
} {
    const chosen = shallowRef<Range | null>(null);
    const words = shallowRef("");
    let isPressed = false;
    let waiting: number | undefined;

    function read(): void {
        const selection = window.getSelection();
        const range = selection?.rangeCount ? selection.getRangeAt(0) : null;
        const text = range === null || range.collapsed ? null : textOf(range);

        const within = range === null || text === null ? null : wordsWithin(text, range);

        words.value = within === null ? "" : String(selection).trim();
        chosen.value = within;
    }

    function waitForStill(): void {
        window.clearTimeout(waiting);

        if (!isPressed) waiting = window.setTimeout(read, STILL_MILLISECONDS);
    }

    function press(): void {
        isPressed = true;
    }

    function release(): void {
        isPressed = false;
        waitForStill();
    }

    /** Takes the choice away, at once. */
    function letGo(): void {
        window.clearTimeout(waiting);
        window.getSelection()?.removeAllRanges();
        words.value = "";
        chosen.value = null;
    }

    onMounted(() => {
        document.addEventListener("selectionchange", waitForStill);
        document.addEventListener("pointerdown", press, true);
        document.addEventListener("pointerup", release, true);
        document.addEventListener("pointercancel", release, true);
    });

    onBeforeUnmount(() => {
        window.clearTimeout(waiting);
        document.removeEventListener("selectionchange", waitForStill);
        document.removeEventListener("pointerdown", press, true);
        document.removeEventListener("pointerup", release, true);
        document.removeEventListener("pointercancel", release, true);
    });

    return { chosen, words, letGo };
}

/**
 * The choice as far as it stands in the text; none when words outside it are chosen too. Three quick clicks on the last
 * paragraph choose up to the start of what follows the text, without a word of it.
 */
function wordsWithin(text: HTMLElement, range: Range): Range | null {
    if (!text.contains(range.startContainer)) return null;

    const within = range.cloneRange();

    if (text.contains(range.endContainer)) return within;

    within.setEnd(text, text.childNodes.length);

    return within.toString().trim() === range.toString().trim() ? within : null;
}
