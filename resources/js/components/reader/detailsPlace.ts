import type { Ref } from "vue";
import { chooseStored, useStoredChoice } from "@shared/useStoredChoice";

/** Where a record can show its details: beside its text, on top of it, or on one line under its title. */
export const DETAILS_PLACES = ["beside", "top", "hidden"] as const;

export type DetailsPlace = (typeof DETAILS_PLACES)[number];

const STORAGE_KEY = "record-details";

/**
 * What shows on top of the text at each place. Beside it only stands there where the reader has no room for a column, and a
 * phone, which offers no choice, always has it there.
 */
export const SHOWN_ON_TOP: Record<DetailsPlace, string> = {
    beside: "@3xl:hidden",
    top: "",
    hidden: "min-[761px]:hidden",
};

/** Where the viewer wants the details of a record, the same for every record in this browser. */
export function useDetailsPlace(): Readonly<Ref<DetailsPlace>> {
    return useStoredChoice(STORAGE_KEY, DETAILS_PLACES);
}

/** Puts the details of every record on the page there, and of each one opened later. */
export function chooseDetailsPlace(place: DetailsPlace): void {
    chooseStored(STORAGE_KEY, place);
}
