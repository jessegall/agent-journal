import { computed, inject, provide } from "vue";
import { isProtectedViewOpen } from "@/composables/protectedView";
import type { ComputedRef, InjectionKey } from "vue";

const isStaleKey: InjectionKey<ComputedRef<boolean>> = Symbol("the window shows its last read after a failed refresh");

/**
 * Notifies a window's content whether what it shows is its last read, kept after a refresh failed.
 */
export function provideIsStale(isStale: ComputedRef<boolean>): void {
    provide(isStaleKey, isStale);
}

/**
 * Whether the window shows its last read after a refresh failed, so its actions wait for a read that succeeds;
 * outside a window it is stale while the shell's protected view is closed: from a lost connection until a fresh
 * authorization answers, a Back included.
 */
export function useIsStale(): ComputedRef<boolean> {
    return inject(
        isStaleKey,
        computed(() => !isProtectedViewOpen.value),
        false,
    );
}
