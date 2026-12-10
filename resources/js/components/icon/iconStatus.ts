const ICON_STATUSES = ["locked", "busy", "done", "failed", "ended"] as const;

/** Where the record or run an icon stands for is. */
export type IconStatus = (typeof ICON_STATUSES)[number];

/** The status a mark a page sends names, or none when the mark is not one the icon draws. */
export function iconStatusOf(mark: string | null): IconStatus | null {
    return ICON_STATUSES.find((status) => status === mark) ?? null;
}
