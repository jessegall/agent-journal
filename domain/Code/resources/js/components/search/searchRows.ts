import type { IconName } from "@components/icon/Icon.vue";
import type { NamePart } from "@shared/spotlightMatches";

/** One row of the search window: a file with its path, or an action without one. */
export type SearchRow = {
    name: string;
    parts?: NamePart[];
    detail?: NamePart[];
    icon: IconName;
    keys?: string;
    path: string | null;
    line?: number;
    place?: string;
    isCode?: boolean;
    choose: () => void;
};

/** Rows under one title, with how many more there are than shown. */
export type SearchSection = { title: string | null; more: number; rows: SearchRow[] };
