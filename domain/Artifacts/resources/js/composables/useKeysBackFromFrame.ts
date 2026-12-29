import { useEventListener, useTimeoutFn } from "@vueuse/core";
import type { Ref } from "vue";

const COPYING = 1000;

/**
 * Takes the keyboard back after a click in a frame inside the element, so the keys of the page work again. The words
 * selected in the frame stay selected: pressing Cmd or Ctrl gives the frame the keyboard for a moment to copy them.
 * Nothing is read from the frame and it sends nothing.
 */
export function useKeysBackFromFrame(target: Ref<HTMLElement | null>, isOn: () => boolean): void {
    let clicked: HTMLIFrameElement | null = null;
    let isLent = false;

    const lending = useTimeoutFn(
        () => {
            isLent = false;
            takeBack();
        },
        COPYING,
        { immediate: false },
    );

    // The focused element is only known once the window has lost the focus.
    useEventListener("blur", () => setTimeout(takeBack));
    useEventListener("pointerdown", () => (clicked = null), { capture: true });
    useEventListener("keydown", lend, { capture: true });

    function takeBack(): void {
        const focused = document.activeElement;

        if (isLent || !isOn() || !(focused instanceof HTMLIFrameElement) || !target.value?.contains(focused)) return;

        clicked = focused;
        focused.blur();
        window.focus();
    }

    function lend(event: KeyboardEvent): void {
        if (event.key !== "Meta" && event.key !== "Control") return;
        if (clicked === null || !clicked.isConnected || document.activeElement !== document.body) return;

        isLent = true;
        clicked.focus();
        lending.start();
    }
}
