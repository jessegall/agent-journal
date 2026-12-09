import { NumberGroupResource, ProjectResource, ListPageLayoutData, ReaderPage } from '../core';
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
layout: ListPageLayoutData,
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
layout: ListPageLayoutData,
title?: string | null,
};
export type RulesPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
