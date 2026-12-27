import { ref, watch } from "vue";
import { TYPING_PAUSE } from "./savedChange";
import { useDelayedWork } from "./useDelayedWork";

/**
 * A text that saves itself: what is typed goes to `onText` a moment after the typing stops, or at once with `give`, as
 * when the field is left. A text that is as it was saved goes nowhere, and one saved elsewhere takes its place.
 */
export function useTypedText(saved: () => string, onText: (text: string) => void) {
    const typed = ref(saved());
    const giving = useDelayedWork(give, TYPING_PAUSE);

    watch(saved, (text) => (typed.value = text));

    function give(): void {
        giving.drop();

        const text = typed.value.trim();

        if (text !== saved()) onText(text);
    }

    return { typed, give, giveSoon: () => giving.askFor() };
}
