import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateRuleData = {
readonly text: string,
};
export type RuleAction = 'approve' | 'deny' | 'remove';
export type RuleResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly status: RuleStatus,
};
export type RuleShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type RuleStatus = 'proposed' | 'active' | 'refused';
export type RulesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type RulesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateRuleData = {
readonly text?: string,
readonly status?: RuleStatus,
};
