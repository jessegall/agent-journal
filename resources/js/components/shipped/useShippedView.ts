import { router } from "@inertiajs/vue3";
import { computed, ref, watch, type ComputedRef } from "vue";
import type { ShippedStateData } from "@/generated/types/core";

/**
 * Whether a shipped record's comparison with its original is open. The changed parts are read as it opens, and again
 * after each change to them; it closes once nothing differs any more.
 */
export function useShippedView(state: () => ShippedStateData | null): {
    isOpen: ComputedRef<boolean>;
    open: () => void;
    close: () => void;
} {
    const isAsked = ref(false);
    const isOpen = computed(() => isAsked.value && state() !== null);

    function read(): void {
        router.reload({ only: ["originals"], preserveErrors: true });
    }

    watch(
        () => JSON.stringify(state()),
        () => {
            if (state() === null) isAsked.value = false;
            else if (isAsked.value) read();
        },
    );

    return {
        isOpen,
        open: () => {
            isAsked.value = true;
            read();
        },
        close: () => (isAsked.value = false),
    };
}
