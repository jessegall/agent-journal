import { computed, inject, provide, type ComputedRef, type InjectionKey } from "vue";

/**
 * Where a record page leads: back to the list it came from while that list is hidden, and Close to the list. In a panel
 * beside a page both always show, and the page keeps its state.
 */
export type RecordNavigation = {
    back?: { href: string; label: string };
    close?: { href: string };
    isInPanel?: boolean;
};

const recordNavigationKey: InjectionKey<() => RecordNavigation> = Symbol("recordNavigation");

/** Offers the record pages inside where Back and Close lead. */
export function provideRecordNavigation(navigation: () => RecordNavigation): void {
    provide(recordNavigationKey, navigation);
}

/** Where Back and Close of the record page lead; nowhere outside a list page. */
export function useRecordNavigation(): ComputedRef<RecordNavigation> {
    const navigation = inject(recordNavigationKey, () => ({}));

    return computed(navigation);
}
