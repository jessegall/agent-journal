/**
 * A list page's props as its page draws them: every prop the page is sent, leaving out recordActions, which only a
 * context menu's partial reload reads.
 */
export type ListPageProps<T extends { recordActions?: unknown }> = Required<Omit<T, "recordActions">>;
