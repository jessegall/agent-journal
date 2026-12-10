import { router, usePage } from "@inertiajs/vue3";
import { computed, toValue, type MaybeRefOrGetter } from "vue";
import { usePanelVisit } from "./usePanelVisit";

/**
 * One panel occurrence of a record: its value under its own key, "<prefix>_<id>", read by naming the id in the
 * visit's list field, through its own panel handle.
 */
export function useOccurrence<T>(prefix: string, field: string, id: MaybeRefOrGetter<string>) {
    const page = usePage();
    const key = computed(() => `${prefix}_${toValue(id)}`);
    const handle = usePanelVisit(
        () => [key.value],
        (options) => router.reload({ ...options, data: { [field]: [toValue(id)] } }),
    );
    const value = computed(() => page.props[key.value] as T | null | undefined);

    return { ...handle, key, value };
}
