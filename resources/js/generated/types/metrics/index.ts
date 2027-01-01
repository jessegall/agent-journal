import { PageActionData, CreationFormData, Icon, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData } from '../core';
export type MetricActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type MetricBatch = {
readonly metric: string,
readonly points: PointDraft[],
readonly project: string | null,
readonly unit: string | null,
readonly isNew: boolean,
};
export type MetricChangeData = {
readonly was: string,
readonly by: string,
readonly changedAt: string,
};
export type MetricChartLine = {
readonly line: string,
readonly metricId: string,
readonly x: string | null,
readonly split: string | null,
readonly selection: MetricSelection,
};
export type MetricData = {
readonly id: string,
readonly name: string,
readonly delete: PageActionData,
};
export type MetricLabels = {
readonly values: Record<string, number | string>,
};
export type MetricListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type MetricNumberData = {
readonly id: string,
readonly value: string,
readonly version: number,
readonly at: string,
readonly labels: string,
readonly by: string,
readonly changes: MetricChangeData[],
readonly correctHref: string,
readonly delete: PageActionData,
};
export type MetricNumbersData = {
readonly rows: MetricNumberData[],
readonly total: number,
readonly page: number,
readonly pages: number,
};
export type MetricPointChangeResource = {
readonly id: string,
readonly metricId: string,
readonly pointId: string,
readonly actorId: string,
readonly value: string,
readonly at: string,
readonly offsetMinutes: number,
readonly labels: Record<string, number | string>,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: MetricResource | null,
};
export type MetricPointResource = {
readonly id: string,
readonly metricId: string,
readonly actorId: string,
readonly value: string,
readonly at: string,
readonly offsetMinutes: number,
readonly isEntryTime: boolean,
readonly labels: Record<string, number | string>,
readonly labelsKey: string,
readonly isFed: boolean,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: MetricResource | null,
};
export type MetricResource = {
readonly id: string,
readonly actorId: string,
readonly projectId: string | null,
readonly name: string,
readonly nameKey: string,
readonly closeKey: string,
readonly unit: string | null,
readonly prunedThrough: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly corrections: MetricPointChangeResource[],
readonly latestPoint: MetricPointResource | null,
readonly points: MetricPointResource[],
};
export type MetricSelection = {
readonly labels: MetricLabels,
readonly from: undefined | null,
readonly until: undefined | null,
};
export type MetricShowPage = {
metric: MetricData,
line: string,
chart: string | null,
numbers: MetricNumbersData,
title: string,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MetricSummary = {
readonly count: number,
readonly mark: string,
readonly sum: string | null,
readonly mean: string | null,
};
export type MetricsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MetricsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PointCorrection = {
readonly pointId: string,
readonly version: number,
readonly value: string,
readonly at: undefined | null,
readonly labels: MetricLabels | null,
};
export type PointDraft = {
readonly value: string,
readonly at: string,
readonly isEntryTime: boolean,
readonly labels: MetricLabels,
};
export type ReadShow = 'points' | 'last' | 'sum' | 'mean';
export type StoredMetric = {
readonly metricId: string,
readonly name: string,
readonly points: StoredPoint[],
readonly unit: string | null,
};
export type StoredPoint = {
readonly pointId: string,
readonly value: string,
readonly at: string,
readonly version: number,
readonly wasSaved: boolean,
};
