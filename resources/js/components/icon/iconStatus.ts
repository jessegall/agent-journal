import type { IconMark } from "@/generated/types/core";

const ICON_STATUSES: readonly IconMark[] = ["locked", "busy", "waiting", "done", "failed", "ended", "local", "github"];

/** Where the record or run an icon stands for is, as the server names it. */
export type IconStatus = IconMark;

/** The status a mark a page sends names, or none when the mark is not one the icon draws. */
export function iconStatusOf(mark: string | null): IconStatus | null {
    return ICON_STATUSES.find((status) => status === mark) ?? null;
}
