import type {
    ListDetailData,
    ListSearchData,
    ListFiltersData,
    ListFrameData,
    ListGroupData,
    ListLandingData,
    ListPageItemData,
    ListPagePagerData,
    ListResultsData,
    ListSectionData,
    PageLinkData,
    WayData,
} from "@/generated/types/core";

/** What a test gives to build the four props of a list page. */
export type ListPageGiven = Partial<ListFrameData> & {
    slotComponent?: ListDetailData["component"];
    isListHidden?: boolean;
    items?: ListPageItemData[];
    pager?: ListPagePagerData;
    total?: number;
    sections?: ListSectionData[];
    groups?: ListGroupData[];
    isBlank?: boolean;
    selectedKey?: string | null;
    listHref?: string;
    filters?: PageLinkData[];
    search?: ListSearchData;
    landing?: ListLandingData;
    landingCards?: WayData[];
};

/** The props of a list page as its page object sends them, with only what a test cares about given. */
export function listPageLayout(given: ListPageGiven = {}): {
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    landing: ListLandingData | null;
    landingCards: WayData[];
    detail: ListDetailData | null;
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
            sections: given.sections ?? [],
            groups: given.groups ?? [],
            found: null,
            hiddenGroupCount: 0,
        },
        frame: {
            title: given.title ?? "Rows",
            actions: given.actions ?? { secondary: [] },
            note: given.note ?? null,
            empty: given.empty ?? { icon: "document", title: "No rows yet", text: "Rows show here." },
            itemComponent: given.itemComponent,
            forms: given.forms ?? [],
            menu: given.menu ?? null,
            exampleHref: given.exampleHref ?? null,
        },
        filters: {
            listHref: given.listHref ?? "/rows",
            choices: given.filters ?? [],
            groups: [],
            owners: null,
            clearHref: given.filters?.[0]?.href ?? "",
            search: given.search ?? null,
            noneHere: null,
            filterLabel: "Filter",
            removeLabel: "Remove filter",
        },
        selectedKey: given.selectedKey ?? null,
        landing: given.landing ?? null,
        landingCards: given.landingCards ?? [],
        detail: given.slotComponent
            ? { component: given.slotComponent, isListHidden: given.isListHidden ?? false }
            : null,
    };
}
