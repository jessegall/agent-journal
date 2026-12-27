import { inject, provide, type InjectionKey } from "vue";

/**
 * Where a list of a panel stands: the name its viewer's choices are kept under, the address its position is kept under, and
 * the name of the prop that holds one of its values.
 */
export type PanelListPlace = { name: string; address: string; valueName: (value: string) => string };

/** A list was drawn where nothing around it says where it stands. */
export class PanelListPlaceMissing extends Error {
    constructor() {
        super("A list of a panel needs a page panel or a card around it.");
    }
}

export const PANEL_LIST_PLACE: InjectionKey<() => PanelListPlace> = Symbol("panel-list-place");

/** Gives the lists below the place they stand in, read as each of them is drawn. */
export function providePanelListPlace(place: () => PanelListPlace): void {
    provide(PANEL_LIST_PLACE, place);
}

/** The place the list stands in. */
export function usePanelListPlace(): PanelListPlace {
    const place = inject(PANEL_LIST_PLACE, null);

    if (place === null) throw new PanelListPlaceMissing();

    return place();
}
