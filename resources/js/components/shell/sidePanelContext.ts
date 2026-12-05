import { inject, provide } from "vue";
import type { InjectionKey } from "vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * Where a record's content is shown, in the stack of side panels or beside a page's own content: Back reaches the
 * panel under it, Close takes it away, and move takes it to the other place: an icon button named by its label.
 */
export type SidePanelPosition = {
    backLabel: string | null;
    back(): void;
    close(): void;
    move: { label: string; icon: IconName; run(): void } | null;
};

const LOCATION: InjectionKey<SidePanelPosition> = Symbol("journal.side-panel");

export function provideSidePanel(location: SidePanelPosition): void {
    provide(LOCATION, location);
}

/**
 * The place this content shows in; content shown where none was provided has none.
 */
export function useSidePanel(): SidePanelPosition | null {
    return inject(LOCATION, null);
}
