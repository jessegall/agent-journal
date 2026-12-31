import { computed, inject, provide, type ComputedRef, type InjectionKey } from "vue";

export const SIDEBAR_IS_MINI: InjectionKey<ComputedRef<boolean>> = Symbol("sidebar-is-mini");

/** Says for every row below whether the sidebar is folded. */
export function provideSidebarMini(isMini: () => boolean): void {
    provide(SIDEBAR_IS_MINI, computed(isMini));
}

/** Whether the sidebar this row stands in is folded; a row outside a sidebar is not. */
export function useSidebarMini(): ComputedRef<boolean> {
    return inject(
        SIDEBAR_IS_MINI,
        computed(() => false),
    );
}
