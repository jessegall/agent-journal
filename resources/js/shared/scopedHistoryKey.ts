import { usePage, useRemember } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import type { ComputedRef, Ref } from "vue";

/**
 * Who a remembered value belongs to: the viewer's id and the viewer's authority (its type).
 */
export type HistoryScope = { viewer?: string; authority: string };

/**
 * The key a value is remembered under in the history entry, so another viewer or authority never reads it.
 */
export function scopedHistoryKey(scope: HistoryScope, field: string, ...identifiers: string[]): string {
    return JSON.stringify([scope.viewer, scope.authority, field, ...identifiers]);
}

/**
 * The scope of the page as it is now: a guest has no viewer id.
 */
export function useHistoryScope(): ComputedRef<HistoryScope> {
    const page = usePage();

    return computed(() => ({
        viewer: page.props.viewer.id,
        authority: page.props.viewer.type,
    }));
}

/**
 * A value remembered in the history entry under a scoped key, as the ref it was handed. Inertia's type for a remembered
 * ref says Ref<Ref<T>> | Ref<T>; at run time it hands the same ref back, so the type is narrowed to that here once.
 */
export function useRememberedReference<T extends object>(initial: T, key: string): Ref<T> {
    const held: Ref<T> = ref(initial) as Ref<T>;

    return useRemember<Ref<T>>(held, key) as Ref<T>;
}
