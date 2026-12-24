import { computed, ref } from "vue";
import type { AutomationStartPlaceData } from "@generated/types/automation";

/** The chat chosen for the next automation, which the box, the examples and Start fresh share. */
const chosen = ref<string | null>(null);

/**
 * The chat a new automation will stand in: the chosen one while it is offered, else the one opened last.
 */
export function useStartPlace(places: () => AutomationStartPlaceData[]) {
    const place = computed(() => places().find((one) => one.place === chosen.value) ?? places().at(0) ?? null);

    function choose(reference: string): void {
        chosen.value = reference;
    }

    return { place, choose };
}
