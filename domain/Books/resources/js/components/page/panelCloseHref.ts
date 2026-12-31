import type { ComputedRef, InjectionKey } from "vue";

/** Where the panel beside a page of a book leads when it is closed. */
export const panelCloseHrefKey: InjectionKey<ComputedRef<string>> = Symbol("panelCloseHref");
