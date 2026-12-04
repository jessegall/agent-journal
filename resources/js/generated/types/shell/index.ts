import { LayoutMenuData, PaletteHitData, PaletteSourceData, NotificationChangeItem, NotificationItem } from '../core';
export type NotificationChangePage = {
readonly isReset: boolean,
readonly version: string,
readonly unread: number,
readonly nextCursor: string | null,
readonly cursor: string,
readonly changes: NotificationChangeItem[],
};
export type NotificationChangesInput = {
readonly since: string,
};
export type NotificationPage = {
readonly through: string | null,
readonly version: string,
readonly unread: number,
readonly nextCursor: string | null,
readonly changesCursor: string | null,
readonly items: NotificationItem[],
};
export type NotificationPageInput = {
readonly cursor: string | null,
};
export type PaletteSearchData = {
readonly status: string,
readonly hits: PaletteHitData[],
readonly directOpenLabel: string | null,
readonly hints: string[],
readonly alternatives: PaletteSourceData[],
readonly narrowerScopes: string[],
readonly reason: string | null,
readonly continuation: string | null,
readonly directOpen?: PaletteHitData,
};
export type PaletteSourcesData = {
readonly prefix: string,
readonly sources: PaletteSourceData[],
readonly nextAfter: string | null,
};
export type RecordMenuReplyData = {
readonly menu: LayoutMenuData,
};
export type RecordMenuTargetData = {
readonly key: string,
readonly type: string,
readonly id: string,
};
export type SearchInput = {
readonly query: string,
readonly within: string | null,
readonly limit: number | null,
readonly continuation: string | null,
};
export type SearchSourcesInput = {
readonly prefix: string,
readonly after: string | null,
};
