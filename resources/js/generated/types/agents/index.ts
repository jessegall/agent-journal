import { ListPageRowData } from '../core';
export type AgentRecordListData = {
readonly key: string,
readonly label: string,
readonly emptyNotice: string,
readonly count: number,
};
export type AgentRecordPageData = {
readonly rows: ListPageRowData[],
readonly total: number,
};
export type AgentRecordsInput = {
readonly agentId: string,
readonly list: string,
readonly search: string,
readonly page: number,
};
