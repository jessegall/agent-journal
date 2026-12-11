import { ListResultsData, ListFrameData, ListFiltersData, RecordReaderData } from '../core';
export type AccountsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type AgentResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly driver: string,
readonly model: string,
};
export type AgentShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type AgentsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type AgentsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type CreateAgentData = {
readonly name: string,
readonly driver: string,
readonly model: string,
readonly accountId?: string,
};
export type UpdateAgentData = {
readonly name: string,
};
