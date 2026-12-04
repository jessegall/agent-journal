import { computed, ref } from "vue";
import type { ComputedRef, Ref } from "vue";

// How close to the top of the window the pointer brings the bars back, and how far below it they slide away again.
const REVEAL_DISTANCE = 8;
const CONCEAL_DISTANCE = 110;

const isOn = ref(false);
const isRevealed = ref(false);

function followPointer(event: MouseEvent): void {
    if (event.clientY <= REVEAL_DISTANCE) isRevealed.value = true;
    else if (event.clientY > CONCEAL_DISTANCE) isRevealed.value = false;
}

/**
 * Focus mode gives a page the whole window: the top bar and the page's own bar slide away, and come back while the
 * pointer is at the top of the window.
 */
export function useFocusMode(): {
    isOn: Ref<boolean>;
    areBarsHidden: ComputedRef<boolean>;
    toggle(): void;
    leave(): void;
} {
    function turn(on: boolean): void {
        isOn.value = on;
        isRevealed.value = false;

        if (on) window.addEventListener("mousemove", followPointer);
        else window.removeEventListener("mousemove", followPointer);
    }

    return {
        isOn,
        areBarsHidden: computed(() => isOn.value && !isRevealed.value),
        toggle: () => turn(!isOn.value),
        leave: () => turn(false),
    };
}
