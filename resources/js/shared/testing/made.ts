import type { ListPageItemData, PageActionData, PanelItemData } from "@/generated/types/core";

/** An action of a page as the server sends it, with only what a test cares about given. */
export function pageAction(given: Partial<PageActionData> = {}): PageActionData {
    return {
        key: null,
        label: "Go",
        icon: null,
        href: null,
        dialog: null,
        options: [],
        isDrafted: false,
        optionsLabel: null,
        only: [],
        method: "post",
        confirm: null,
        isDownload: false,
        isDangerous: false,
        disabledReason: null,
        adds: null,
        opensOwnPage: false,
        isIconWhenNarrow: false,
        ...given,
    };
}

/** A row of a list as the server sends it, with only what a test cares about given. */
export function listRow<Given extends Partial<ListPageItemData>>(given: Given): ListPageItemData & Given {
    return {
        key: "row",
        label: "Row",
        line: null,
        icon: "document",
        iconStatus: null,
        iconStatusLabel: null,
        contextMenu: null,
        actions: [],
        href: null,
        isUnread: false,
        lineType: null,
        section: null,
        ownerGroup: null,
        sharedWith: null,
        image: null,
        driverMark: null,
        detail: null,
        tag: null,
        openAction: null,
        isNaming: false,
        facts: null,
        lineSince: null,
        ...given,
    };
}

/** A row of a panel as the server sends it, with only what a test cares about given. */
export function panelItem<Given extends Partial<PanelItemData>>(given: Given): PanelItemData & Given {
    return {
        ...listRow({}),
        group: null,
        note: null,
        number: null,
        mark: null,
        aside: null,
        noteLine: null,
        version: null,
        hasEnded: false,
        noteTime: null,
        focus: null,
        lineHref: null,
        ...given,
    };
}
