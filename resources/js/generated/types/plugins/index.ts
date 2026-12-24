import { BreadcrumbData, ListPagePagerData, Icon, StateTone } from '../core';
export type CheckRunState = 'queued' | 'running' | 'passed' | 'findings' | 'incomplete' | 'failed' | 'cancelled';
export type CheckRuns = 'manual' | 'after_edits';
export type CheckTrigger = 'manual' | 'edits';
export type CheckoutScope = 'own' | 'shared';
export type ListChangeData = {
readonly added: string[],
readonly removed: string[],
};
export type PluginAddFolderPage = {
ways: PluginWayData[],
toReview: PluginLineData[],
stageHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginAddGitPage = {
ways: PluginWayData[],
toReview: PluginLineData[],
stageHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginAddIncludedPage = {
included: PluginOfferData[],
ways: PluginWayData[],
toReview: PluginLineData[],
stageHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginAddListPage = {
address: string | null,
listing: PluginListingData,
ways: PluginWayData[],
toReview: PluginLineData[],
stageHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginAddPageLayout = {
ways: PluginWayData[],
toReview: PluginLineData[],
stageHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginApprovalData = {
readonly href: string,
readonly digest: string,
};
export type PluginChangeData = {
readonly label: string,
readonly added: string[],
readonly removed: string[],
readonly warning: string | null,
};
export type PluginCheckData = {
readonly id: string,
readonly paths: string[],
};
export type PluginCheckRunResource = {
readonly id: string,
readonly pluginId: string,
readonly releaseId: string,
readonly projectId: string,
readonly checkoutId: string | null,
readonly actorId: string,
readonly grantRevision: number,
readonly state: CheckRunState,
readonly claim: string | null,
readonly claimedUntil: undefined | null,
readonly snapshotFolder: string | null,
readonly snapshotDigest: string | null,
readonly head: string | null,
readonly coverage: Record<string | number, any> | null,
readonly reason: string | null,
readonly endedAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly checkKey: string,
readonly trigger: CheckTrigger,
readonly checkoutScope: CheckoutScope,
readonly startedAt: undefined | null,
readonly filesChecked: number,
readonly filesTotal: number,
readonly findingsCount: number,
};
export type PluginCheckoutData = {
readonly id: string | null,
readonly label: string,
};
export type PluginContentsData = {
readonly rights: PluginRightData[],
readonly checks: PluginCheckData[],
readonly skills: string[],
readonly details: PluginFactData[],
};
export type PluginCoverageData = {
readonly checked: string[],
readonly missed: number,
readonly missedFiles: number,
readonly skippedFiles: PluginMissedFilesData[],
readonly skipped: PluginSkippedRuleData[],
readonly leftOut: PluginSkippedRuleData[],
};
export type PluginFactData = {
readonly label: string,
readonly lines: string[],
};
export type PluginFindingCountData = {
readonly label: string,
readonly count: number,
readonly href: string,
readonly isChosen: boolean,
};
export type PluginFindingData = {
readonly line: number,
readonly rule: string | null,
readonly text: string | null,
};
export type PluginFindingFileData = {
readonly path: string,
readonly findings: PluginFindingData[],
};
export type PluginFindingResource = {
readonly id: string,
readonly runId: string,
readonly position: number,
readonly rule: string,
readonly path: string,
readonly line: number,
readonly text: string,
readonly folder: string,
};
export type PluginFindingsData = {
readonly total: number,
readonly listed: number,
readonly rules: PluginFindingCountData[],
readonly folders: PluginFindingCountData[],
readonly changed: PluginFindingCountData,
readonly files: PluginFindingFileData[],
readonly pager: ListPagePagerData,
};
export type PluginGroupData = {
readonly label: string,
readonly plugins: PluginRowData[],
};
export type PluginLineData = {
readonly name: string,
readonly line: string,
readonly href: string,
};
export type PluginListEntryData = {
readonly key: string,
readonly version: string,
readonly repository: string,
readonly revision: string,
readonly commit: string,
};
export type PluginListFilter = 'all' | 'installed';
export type PluginListingData = {
readonly offers: PluginOfferData[],
readonly refusal: PluginRefusalData | null,
};
export type PluginMissedFilesData = {
readonly reason: string | null,
readonly count: number,
readonly files: string[],
};
export type PluginOfferData = {
readonly name: string,
readonly line: string,
readonly isInstalled: boolean,
readonly source: PluginSourceType,
readonly location: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type PluginOutcomeData = {
readonly state: CheckRunState,
readonly isUnavailable: boolean,
readonly label: string,
readonly lines: string[],
readonly reason: string | null,
};
export type PluginProjectData = {
readonly id: string,
readonly name: string,
readonly line: string,
readonly isOn: boolean,
readonly state: StateLabelData | null,
readonly switchHref: string | null,
readonly href: string,
readonly updateHref: string | null,
};
export type PluginProjectPage = {
choice: ProjectPluginPageData,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginRecordData = {
readonly name: string,
readonly version: string,
readonly source: string,
readonly addedAt: string,
readonly canTurnOn: boolean,
readonly waiting: PluginLineData | null,
readonly projects: PluginProjectData[],
readonly releases: PluginReleaseLineData[],
readonly contents: PluginContentsData,
};
export type PluginRefusalData = {
readonly title: string,
readonly detail: string | null,
readonly isWarning: boolean,
};
export type PluginReleaseLineData = {
readonly id: string,
readonly version: string,
readonly status: PluginReleaseStatus,
readonly since: string,
readonly projects: number,
readonly reviewHref: string | null,
readonly revokeHref: string | null,
};
export type PluginReleasePreviewData = {
readonly plugin: string,
readonly release: string,
readonly key: string,
readonly name: string,
readonly version: string,
readonly source: ReleaseSourceData,
readonly digest: string,
readonly files: string[],
readonly permissions: string[],
readonly checks: Record<string, string[]>,
readonly settings: Record<string, any>,
readonly status: PluginReleaseStatus,
};
export type PluginReleaseResource = {
readonly id: string,
readonly pluginId: string,
readonly version: string,
readonly commit: string | null,
readonly manifestVersion: number,
readonly protocolVersion: number,
readonly digest: string,
readonly manifest: Record<string | number, any>,
readonly capabilities: Record<string | number, any>,
readonly approvedAt: undefined | null,
readonly revokedAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly sourceType: PluginSourceType,
readonly sourceLocation: string,
readonly sourceRevision: string | null,
};
export type PluginReleaseStatus = 'staged' | 'approved' | 'revoked';
export type PluginResource = {
readonly id: string,
readonly actorId: string,
readonly key: string,
readonly source: string,
readonly status: PluginStatus,
readonly createdAt: string,
readonly updatedAt: string,
};
export type PluginReviewData = {
readonly name: string,
readonly version: string,
readonly source: string,
readonly place: string,
readonly origin: PluginFactData[],
readonly state: StateLabelData,
readonly contents: PluginContentsData,
readonly settings: PluginFactData[],
readonly approval: PluginApprovalData | null,
};
export type PluginReviewPage = {
review: PluginReviewData,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginRightData = {
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
};
export type PluginRowData = {
readonly id: string,
readonly name: string,
readonly source: string,
readonly version: string,
readonly projects: string,
readonly state: StateLabelData,
readonly step: PluginStepData | null,
readonly href: string,
};
export type PluginRunActionsData = {
readonly cancelHref: string | null,
readonly retryHref: string | null,
readonly checkoutHref: string | null,
};
export type PluginRunLineData = {
readonly id: string,
readonly state: StateLabelData,
readonly at: string,
readonly by: string,
readonly href: string,
};
export type PluginRunPage = {
run: PluginRunPageData,
findings: PluginFindingsData,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginRunPageData = {
readonly outcome: PluginOutcomeData,
readonly times: PluginRunTimesData,
readonly coverage: PluginCoverageData | null,
readonly facts: PluginFactData[],
readonly details: PluginFactData[],
readonly actions: PluginRunActionsData,
};
export type PluginRunTimesData = {
readonly queuedAt: string,
readonly startedAt: string | null,
readonly endedAt: string | null,
};
export type PluginSettingData = {
readonly key: string,
readonly type: PluginSettingType,
readonly value: boolean | number | string | string[],
readonly choices: string[],
};
export type PluginSettingType = 'flag' | 'text' | 'number' | 'choice' | 'paths';
export type PluginShowPage = {
plugin: PluginRecordData,
addHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginSkippedRuleData = {
readonly rule: string | null,
readonly file: string | null,
readonly reason: string | null,
};
export type PluginSourceType = 'shipped' | 'folder' | 'git';
export type PluginStatus = 'installed' | 'removed';
export type PluginStepData = {
readonly label: string,
readonly href: string,
};
export type PluginUpdateData = {
readonly meta: string[],
readonly from: string,
readonly to: string,
readonly block: PluginRefusalData | null,
readonly changes: PluginChangeData[],
readonly projects: PluginUpdateProjectData[],
readonly details: PluginFactData[],
readonly form: PluginUpdateFormData,
};
export type PluginUpdateFormData = {
readonly href: string,
readonly digest: string,
readonly seenRevision: number,
readonly isApproving: boolean,
readonly isReady: boolean,
readonly misfits: string[],
readonly settingsHref: string,
};
export type PluginUpdatePage = {
update: PluginUpdateData,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginUpdateProjectData = {
readonly name: string,
readonly line: string,
readonly href: string | null,
};
export type PluginWayData = {
readonly label: string,
readonly icon: Icon,
readonly href: string,
readonly isChosen: boolean,
};
export type PluginsIndexPage = {
isOwner: boolean,
ownerName: string | null,
groups: PluginGroupData[],
included: PluginOfferData[],
stageHref: string,
addHref: string,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginsPageLayout = {
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProjectPluginAccessData = {
readonly managersMayUpdate: boolean,
readonly seenRevision: number,
};
export type ProjectPluginAccessFormData = {
readonly managersMayUpdate: boolean,
readonly accessHref: string | null,
readonly checkouts: PluginCheckoutData[],
readonly checkoutId: string | null,
readonly checkoutHref: string | null,
};
export type ProjectPluginPageData = {
readonly name: string,
readonly project: string,
readonly isOn: boolean,
readonly switchHref: string | null,
readonly startHref: string | null,
readonly settings: ProjectPluginSettingsFormData,
readonly runs: PluginRunLineData[],
readonly release: ProjectPluginReleaseData,
readonly access: ProjectPluginAccessFormData | null,
};
export type ProjectPluginReleaseData = {
readonly version: string,
readonly previous: PluginLineData | null,
readonly update: PluginLineData | null,
};
export type ProjectPluginResource = {
readonly id: string,
readonly pluginId: string,
readonly releaseId: string,
readonly projectId: string,
readonly checkoutId: string | null,
readonly state: ProjectPluginState,
readonly grantRevision: number,
readonly settings: Record<string | number, any>,
readonly createdAt: string,
readonly updatedAt: string,
readonly permissions: Record<string | number, any>,
readonly managersMayUpdate: boolean,
readonly previousReleaseId: string | null,
readonly previousSettings: Record<string | number, any>,
readonly previousPermissions: Record<string | number, any>,
readonly eligiblePaths: Record<string | number, any>,
readonly checkRuns: CheckRuns,
};
export type ProjectPluginSettingsFormData = {
readonly checkRuns: CheckRuns,
readonly paths: string[],
readonly fields: PluginSettingData[],
readonly seenRevision: number,
readonly href: string | null,
};
export type ProjectPluginState = 'off' | 'on';
export type ReleaseComparisonData = {
readonly from: ReleaseVersionData,
readonly to: ReleaseVersionData,
readonly skills: ListChangeData,
readonly permissions: ListChangeData,
readonly checks: ListChangeData,
readonly paths: ListChangeData,
readonly settings: ListChangeData,
readonly misfitSettings: string[],
readonly isCompatible: boolean,
};
export type ReleaseSourceData = {
readonly type: PluginSourceType,
readonly location: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type ReleaseVersionData = {
readonly version: string,
readonly digest: string,
};
export type RestoreProjectPluginData = {
readonly seenRevision: number,
};
export type ScheduleAdvisoryCheckData = {
readonly runId: string,
readonly projectId: string,
readonly checkKey: string,
readonly grantRevision: number,
readonly checkoutScope: CheckoutScope,
readonly checkoutId: string | null,
};
export type SnapshotResult = 'captured' | 'changing' | 'unsupported-source' | 'unavailable' | 'too-large';
export type StagePluginReleaseData = {
readonly source: PluginSourceType,
readonly location: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type StateLabelData = {
readonly label: string,
readonly tone: StateTone,
};
export type UpdateProjectPluginData = {
readonly reviewedDigest: string,
readonly seenRevision: number,
};
export type UpdateProjectPluginSettingsData = {
readonly settings: Record<string, any>,
readonly eligiblePaths: string[],
readonly checkRuns: CheckRuns,
readonly seenRevision: number,
};
export type WaitReason = 'no-machine' | 'files-requested';
