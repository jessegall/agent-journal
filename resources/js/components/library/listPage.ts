import type { UrlMethodPair } from "@inertiajs/core";
import type { IconName } from "./Icon.vue";

/** The state a row's icon carries on its corner: a spinner while busy, a check when done, an alert when it failed. */
export type RowMark = "busy" | "done" | "failed";

/** What the default list row shows of one item: its icon, its label, the line under it, and where it opens, if it does. */
export type ListPageItem = {
    key: string;
    label: string;
    subline?: string | null;
    href?: string | UrlMethodPair;
    icon?: IconName;
    mark?: RowMark | null;
    markLabel?: string;
};

/** One action of a page's header or menu: it opens an address, or runs a handler on the page. */
export type PageAction = { label: string; icon?: IconName; href?: string | UrlMethodPair; run?: () => void };

/** A page's actions: the one primary action, the secondary ones beside it, and the menu behind the ellipsis. */
export type PageActionSet = { primary?: PageAction; secondary?: PageAction[]; menu?: PageAction[] };

/** What a page shows while it has no items, and in its reader while none is chosen. */
export type PageNotice = { icon: IconName; title: string; text: string };

/** Where a paged list stands, and the address parameter that names its page. */
export type ListPagePager = { page: number; lastPage: number; parameter?: string };
