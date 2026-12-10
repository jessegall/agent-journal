import { NumberGroupResource, ProjectResource, ListResultsData, ListFrameData, ListFiltersData, ReaderPage } from '../core';
export type RuleResource = {
readonly projectId: string | null,
readonly text: string,
readonly status: RuleStatus,
readonly reason: string | null,
readonly proposerType: string | null,
readonly proposerId: string | null,
readonly numberGroup?: NumberGroupResource,
readonly project?: ProjectResource,
readonly replacedRule?: RuleResource,
numberGroupId: string,
number: number,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type RuleShowPage = {
target?: RuleView,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type RuleStatus = 'proposed' | 'active' | 'denied' | 'removed';
export type RuleView = {
reader: ReaderPage,
readonly id: string,
readonly number: number,
readonly text: string,
readonly status: RuleStatus,
readonly canReview: boolean,
};
export type RulesIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type RulesPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
