import { inject, onBeforeUnmount, provide, shallowRef, watchEffect, type InjectionKey, type ShallowRef } from "vue";
import type { ViewOption } from "@shared/useViewOption";

/** The view options the open tab of a panel shows in the panel's menu. */
const PANEL_VIEW_OPTIONS: InjectionKey<ShallowRef<ViewOption[]>> = Symbol("panel-view-options");

/** Gives the panel's menu the view options its open tab shows, empty while the tab shows none. */
export function providePanelViewOptions(): ShallowRef<ViewOption[]> {
    const options = shallowRef<ViewOption[]>([]);

    provide(PANEL_VIEW_OPTIONS, options);

    return options;
}

/** Shows the tab's view options in the menu of the panel it is open in, for as long as the tab is open. */
export function showPanelViewOptions(options: () => ViewOption[]): void {
    const shown = inject(PANEL_VIEW_OPTIONS, null);

    if (shown === null) return;

    watchEffect(() => (shown.value = options()));
    onBeforeUnmount(() => (shown.value = []));
}
