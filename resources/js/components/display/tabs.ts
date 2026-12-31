import type { InjectionKey, Ref } from "vue";
import type { IconName } from "@components/icon/Icon.vue";

/** One tab as the Tabs component draws it from data. */
export interface TabItem {
    key: string;
    label: string;
    icon?: IconName;
    /** The number the tab shows beside its label; none or null shows none. */
    count?: number | null;
    closable?: boolean;
    /** The address of a tab that is a page of its own: the tab is a link to it, prefetched on hover. */
    href?: string;
    /** The props a visit from another tab of the same record selects on this tab's page. */
    only?: string[];
}

/** What a Tabs list shares with its tabs: the chosen tab, how to choose or close one, their ids and their look. */
export interface TabsGroup {
    active: Ref<string>;
    select: (value: string) => void;
    close: (value: string) => void;
    tabId: (value: string) => string;
    panelId: (value: string) => string;
    line: Ref<"brand" | "quiet">;
    /** Whether each tab keeps a least width of 56 px, as a window's tab strip does; a record's tabs fit their label. */
    hasLeastWidth: Ref<boolean>;
    /** Whether a tab that is a page of its own keeps the page's state when it is visited. */
    keepsPageState: Ref<boolean>;
    /** Whether a tab can be moved to another place in the list. */
    isReorderable: Ref<boolean>;
    /** Moves the tab of the key one place back or forth in its row. */
    moveBy: (key: string, step: -1 | 1) => void;
}

export const tabsKey: InjectionKey<TabsGroup> = Symbol("tabs");
