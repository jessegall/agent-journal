import { usePage } from "@inertiajs/vue3";
import { inject, provide, type InjectionKey } from "vue";

/**
 * Where a list of a panel stands: the name its viewer's choices are kept under, the address its position is kept under, and
 * the name of the prop that holds one of its values.
 */
export type PanelListPlace = { name: string; address: string; valueName: (value: string) => string };

const PANEL_LIST_PLACE: InjectionKey<PanelListPlace> = Symbol("panel-list-place");

/** Gives the lists below the place they stand in, for a list that is not the page at the address. */
export function providePanelListPlace(place: PanelListPlace): void {
    provide(PANEL_LIST_PLACE, place);
}

/** The place the list stands in: the one it was given, or else the page at the address, whose props hold its values. */
export function usePanelListPlace(): PanelListPlace {
    return inject(PANEL_LIST_PLACE, placeOfPage, true);
}

function placeOfPage(): PanelListPlace {
    const address = usePage().url.split("?")[0];

    return { name: address.split("/").pop() ?? "", address, valueName: (value) => value };
}
