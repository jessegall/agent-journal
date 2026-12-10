import { ListPageItemData } from '../core';
export type AgentItemPageData = {
readonly items: ListPageItemData[],
readonly total: number,
readonly search: string,
readonly page: number,
};
export type AgentRecordListData = {
readonly key: string,
readonly label: string,
readonly emptyNotice: string,
readonly count: number,
readonly changeEvent: string,
};
