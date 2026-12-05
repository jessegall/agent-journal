import { ListPageItemData } from '../core';
export type AgentRecordListData = {
readonly key: string,
readonly label: string,
readonly emptyNotice: string,
readonly count: number,
};
export type AgentRecordPageData = {
readonly items: ListPageItemData[],
readonly total: number,
};
