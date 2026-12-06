import type { ListPageLayoutData, ReaderPage } from "@/generated/types/core";

/** A list page layout as a page object sends it, with only what a test cares about given. */
export function listPageLayout(given: Partial<ListPageLayoutData> = {}): ListPageLayoutData {
    return {
        title: "Rows",
        total: given.items?.length ?? 0,
        isBlank: false,
        items: [],
        selectedKey: null,
        listHref: "/rows",
        actions: { secondary: [], menu: [], menuLabel: "More actions" },
        views: [],
        filters: [],
        pager: { page: 1, lastPage: 1, first_page_url: null, prev_page_url: null, next_page_url: null, last_page_url: null },
        note: null,
        empty: { icon: "document", title: "No rows yet", text: "Rows show here." },
        forms: [],
        ...given,
    };
}


export function readerPage(title: string, subtitle: string | null = null): ReaderPage {
    return { title, subtitle, actions: { menuLabel: "More actions", menu: [], secondary: [] }, tabs: [] };
}
