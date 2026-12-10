import type {
    ListFiltersData,
    ListFrameData,
    ListPageItemData,
    ListPagePagerData,
    ListPageSearchData,
    ListResultsData,
    PageLinkData,
    ReaderPage,
} from "@/generated/types/core";

/** What a test gives to build a list page's four props; each field has the name it had before the layout was split. */
export type ListPageGiven = Partial<ListFrameData> & {
    items?: ListPageItemData[];
    pager?: ListPagePagerData;
    total?: number;
    isBlank?: boolean;
    selectedKey?: string | null;
    listHref?: string;
    filters?: PageLinkData[];
    search?: ListPageSearchData;
};

/** The four props of a list page as its page object sends them, with only what a test cares about given. */
export function listPageLayout(given: ListPageGiven = {}): {
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
} {
    const items = given.items ?? [];

    return {
        results: {
            items,
            pager: given.pager ?? {
                page: 1,
                lastPage: 1,
                first_page_url: null,
                prev_page_url: null,
                next_page_url: null,
                last_page_url: null,
            },
            total: given.total ?? items.length,
            isBlank: given.isBlank ?? false,
        },
        frame: {
            title: given.title ?? "Rows",
            actions: given.actions ?? { secondary: [], menu: [], menuLabel: "More actions" },
            views: given.views ?? [],
            note: given.note ?? null,
            empty: given.empty ?? { icon: "document", title: "No rows yet", text: "Rows show here." },
            start: given.start,
            itemComponent: given.itemComponent,
            slotComponent: given.slotComponent,
            forms: given.forms ?? [],
        },
        filters: {
            listHref: given.listHref ?? "/rows",
            choices: given.filters ?? [],
            search: given.search,
        },
        selectedKey: given.selectedKey ?? null,
    };
}


export function readerPage(title: string, subtitle: string | null = null): ReaderPage {
    return { title, subtitle, actions: { menuLabel: "More actions", menu: [], secondary: [] }, tabs: [] };
}
