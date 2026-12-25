import { inject, provide, type InjectionKey, type Ref } from "vue";

/** What a component in the middle of a reading page can reach of the page around it. */
export type ReadingPage = {
    /** How many of what is searched for stand at each address of the contents; none while the contents show as they are. */
    counts: Ref<Record<string, number> | null>;
    /** The address of the page that was deleted while it is read; none while it stands. */
    gonePath: Ref<string | null>;
    /** The title of the page while it is written in; none while it is read. */
    writtenTitle: Ref<string | null>;
    /** Whether a window stands over the right side of the page, which then keeps room for it. */
    hasWindowBeside: Ref<boolean>;
    searchAll: (words: string) => void;
    /** Puts the cursor in the search of the whole. */
    openSearch: () => void;
    editContents: () => void;
};

const READING_PAGE: InjectionKey<ReadingPage> = Symbol("reading page");

/** Gives the reading page to what it draws. */
export function provideReadingPage(page: ReadingPage): void {
    provide(READING_PAGE, page);
}

/** The reading page around the component; none for one that stands somewhere else. */
export function useReadingPage(): ReadingPage | undefined {
    return inject(READING_PAGE, undefined);
}
