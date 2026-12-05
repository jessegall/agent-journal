import { computed, ref } from "vue";
import type { ComputedRef, Ref } from "vue";

// The pointer reveals the top bar at the window edge and hides it farther down.
const REVEAL_DISTANCE = 8;
const CONCEAL_DISTANCE = 110;

const isOn = ref(false);
const isRevealed = ref(false);
const isAvailable = ref(false);

function followPointer(event: MouseEvent): void {
    if (event.clientY <= REVEAL_DISTANCE) isRevealed.value = true;
    else if (event.clientY > CONCEAL_DISTANCE) isRevealed.value = false;
}

function leaveOnEscape(event: KeyboardEvent): void {
    if (event.key === "Escape" && !event.defaultPrevented) turn(false);
}

function turn(on: boolean): void {
    isOn.value = on;
    isRevealed.value = false;

    if (on) {
        window.addEventListener("mousemove", followPointer);
        window.addEventListener("keydown", leaveOnEscape);
    } else {
        window.removeEventListener("mousemove", followPointer);
        window.removeEventListener("keydown", leaveOnEscape);
    }
}

/** Focus mode hides the shell's top bar while the pointer is away from the top of the window. */
export function useFocusMode(): {
    isOn: Ref<boolean>;
    isAvailable: Ref<boolean>;
    areBarsHidden: ComputedRef<boolean>;
    offer(): void;
    toggle(): void;
    leave(): void;
} {
    return {
        isOn,
        isAvailable,
        areBarsHidden: computed(() => isOn.value && !isRevealed.value),
        offer: () => {
            isAvailable.value = true;
        },
        toggle: () => turn(!isOn.value),
        leave: () => {
            turn(false);
            isAvailable.value = false;
        },
    };
}
