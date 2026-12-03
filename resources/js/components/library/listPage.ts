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

/**
 * One action of a page's header or menu: it opens an address, or runs a handler on the page; a primary action may
 * also offer options behind a caret beside it, such as writing a record yourself or with an agent.
 */
export type PageAction = {
    label: string;
    icon?: IconName;
    href?: string | UrlMethodPair;
    run?: () => void;
    options?: PageAction[];
};

/** One view of a page, such as Sequences beside Runs: its address, and whether it is the one shown. */
export type PageView = { label: string; href: string | UrlMethodPair; isCurrent: boolean };

/** One filter of a list, such as whose runs it shows: chosen or not, and what choosing it does. */
export type PageFilter = { label: string; isCurrent: boolean; run: () => void };

/** A list's search: its field's label, the words searched for, and what searching does. */
export type ListPageSearch = { label: string; words: string; run: (words: string | null) => void };

/** A page's actions: the one primary action, the secondary ones beside it, and the menu behind the ellipsis. */
export type PageActionSet = { primary?: PageAction; secondary?: PageAction[]; menu?: PageAction[] };

/** What a page shows while it has no items, and in its reader while none is chosen. */
export type PageNotice = { icon: IconName; title: string; text: string };

/** Where a paged list stands, and the address parameter that names its page. */
export type ListPagePager = { page: number; lastPage: number; parameter?: string };
