import { PageNoticeData, ListPageLayoutData, ReaderPage } from '../core';
export type RuleList = {
readonly rules: RuleView[],
readonly page: number,
readonly lastPage: number,
readonly total: number,
readonly selected: RuleView | null,
readonly isSelectionMissing: boolean,
};
export type RuleResource = {
readonly id: string,
readonly numberGroupId: string,
readonly number: number,
readonly projectId: string | null,
readonly text: string,
readonly status: RuleStatus,
readonly reason: string | null,
readonly proposerType: string | null,
readonly proposerId: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type RuleStatus = 'proposed' | 'active' | 'denied' | 'removed';
export type RuleView = {
readonly reader: ReaderPage,
readonly id: string,
readonly number: number,
readonly text: string,
readonly status: RuleStatus,
readonly canReview: boolean,
};
export type RulesPage = {
readonly selected: RuleView | null,
readonly missing: PageNoticeData | null,
layout: ListPageLayoutData,
};
