import { inject, provide, ref, watch, type InjectionKey, type Ref } from "vue";

/** How often the list of what a domain adds to the text of a record was asked for from the record's header. */
const LIST_ASKED: InjectionKey<Ref<number>> = Symbol("reader part list");

/** Lets the header of a record open the list its facts hold. */
export function provideReaderPart(): void {
    provide(LIST_ASKED, ref(0));
}

/** Asks for the list; it opens where the reader shows it. */
export function useAskForList(): () => void {
    const asked = inject(LIST_ASKED, null);

    return () => {
        if (asked !== null) asked.value++;
    };
}

/** Runs once the list is asked for, when the place it stands in is on the screen. */
export function useListAsked(place: Readonly<Ref<HTMLElement | null>>, show: () => void): void {
    const asked = inject(LIST_ASKED, null);

    watch(
        () => asked?.value,
        () => {
            if (place.value !== null && place.value.getClientRects().length > 0) show();
        },
        { flush: "post" },
    );
}
