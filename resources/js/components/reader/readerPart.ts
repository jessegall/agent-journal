import { inject, provide, ref, watch, type InjectionKey, type Ref } from "vue";

/** Whether who asked wants to write there, or only to see it. */
type AskedFor = { isWriting: boolean };

/** What a domain adds to a record's reader, asked for from the record's header or the line under its title. */
const PART_ASKED: InjectionKey<Ref<AskedFor | null>> = Symbol("reader part");

/** Lets the header and the title of a record lead to what a domain adds to its reader. */
export function provideReaderPart(): void {
    provide(PART_ASKED, ref(null));
}

/** Asks for the part; it shows where the reader holds it. */
export function useAskForPart(): (asked: AskedFor) => void {
    const part = inject(PART_ASKED, null);

    return (asked) => {
        if (part !== null) part.value = { ...asked };
    };
}

/** Runs once the part is asked for, when the place it stands in is on the screen. */
export function usePartAsked(place: Readonly<Ref<HTMLElement | null>>, show: (asked: AskedFor) => void): void {
    const part = inject(PART_ASKED, null);

    watch(
        () => part?.value,
        (asked) => {
            if (asked && place.value !== null && place.value.getClientRects().length > 0) show(asked);
        },
        { flush: "post" },
    );
}
