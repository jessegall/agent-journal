import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { useDelayedWork } from "@shared/useDelayedWork";

/** The milliseconds a menu waits after the last keystroke before it reads. */
export const CHOICE_SEARCH_DEBOUNCE_MS = 200;

/**
 * The words typed into a menu of choices. The server answers a reload of the prop with the choices they find, also
 * those beyond the first it sent, and names the words it looked for; an answer to other words is read again.
 */
export function useChoiceSearch(prop: string, parameter: string, answered: () => string | null) {
    const words = ref("");
    const typed = computed(() => words.value.trim());
    const reading = useDelayedWork(read, CHOICE_SEARCH_DEBOUNCE_MS);

    function read(): void {
        router.reload({
            only: [prop],
            data: { [parameter]: typed.value },
            preserveUrl: true,
            preserveErrors: true,
            showProgress: false,
        });
    }

    watch(typed, () => reading.askFor());

    watch(answered, (searched) => {
        if (!reading.isWaiting() && (searched ?? "") !== typed.value) read();
    });

    return words;
}
