import { onBeforeUnmount, onMounted, shallowRef, type Ref } from "vue";

/** How long a choice of words stands still before it counts, in milliseconds. */
const STILL_MILLISECONDS = 100;

/**
 * The words chosen in a text with the mouse, touch or the keyboard: once the choice stands still and nothing is pressed,
 * and none while it is empty or runs outside the text.
 */
export function useChosenWords(text: () => HTMLElement | null): {
    chosen: Readonly<Ref<Range | null>>;
    letGo: () => void;
} {
    const chosen = shallowRef<Range | null>(null);
    let isPressed = false;
    let waiting: number | undefined;

    function read(): void {
        const selection = window.getSelection();
        const range = selection?.rangeCount ? selection.getRangeAt(0) : null;
        const element = text();
        const isInText =
            range !== null &&
            !range.collapsed &&
            element !== null &&
            element.contains(range.startContainer) &&
            element.contains(range.endContainer);

        chosen.value = isInText ? range.cloneRange() : null;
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

    return { chosen, letGo };
}
