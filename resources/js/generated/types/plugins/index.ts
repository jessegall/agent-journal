import { WordsOfferData, MessageExtensionData, ChatSwitcherData, ChatMessageSearchData, ChatPinData, ChatLayoutData, ChatPanelData, ChatAgentBarData, ChatAgentTurnData, AgentStartsData, ChatEntryListData, ChatEntryChangesData, MissedReplyData, StartedAgentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, DockItemData, ChatAgentMenuData, ChatAgentUsageData, ChatConnectionData, ChatComposerTopData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
import { ChildCardData, ChildCardBadgeData, PageActionData, PagePanelData, BreadcrumbData, DriverMarkData, Icon, IconStatus, MenuReferenceData, ListFactsData, ReaderStateData, PageComponentData, PageLinkData, Mount, MountSource, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, StateTone } from '../core';
export type BeforePluginConditionData = {
readonly plugin: string,
readonly tool: string | null,
readonly key: string,
};
export type ChatDashboardPage = {
dashboard: ProjectDashboardData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CheckCoverageData = {
readonly checked: string[],
readonly skipped: SkippedRuleData[],
readonly files: string[],
readonly isComplete: boolean,
readonly checker: string | null,
readonly revision: string | null,
readonly reason: string | null,
readonly languages: CheckedLanguageData[],
readonly work: string | null,
};
export type CheckProgressData = {
readonly checked: number,
readonly total: number,
};
export type CheckRunState = 'queued' | 'running' | 'passed' | 'findings' | 'incomplete' | 'failed' | 'cancelled';
export type CheckRuns = 'manual' | 'after_edits';
export type CheckTrigger = 'manual' | 'edits' | 'schedule';
export type CheckWaitReason = 'no-machine' | 'files-requested';
export type CheckedLanguageData = {
readonly language: string,
readonly files: number,
readonly unread: number,
readonly reason: string | null,
};
export type CheckoutScope = 'own' | 'shared';
export type CreatePluginProposalData = {
readonly source: PluginSourceType,
readonly location: string,
readonly reason: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type DashboardBarData = {
readonly label: string,
readonly value: number,
readonly note: string | null,
readonly open: string | null,
};
export type DashboardBarOrder = 'value' | 'given';
export type DashboardBarsBlockData = {
type: 'bars',
readonly items: DashboardBarData[],
readonly title: string | null,
readonly order: DashboardBarOrder,
};
export type DashboardBlockData = {
type: DashboardBlockType,
};
export type DashboardBlockType = 'row' | 'card' | 'heading' | 'text' | 'number' | 'bars' | 'progress' | 'table' | 'list' | 'facts' | 'code' | 'file' | 'trend' | 'button' | 'unsupported';
export type DashboardButtonBlockData = {
type: 'button',
readonly label: string,
readonly key: string,
readonly status: DashboardButtonStatus,
readonly busyWord: string,
readonly pressHref: string,
readonly since: string | null,
readonly stopHref: string | null,
readonly endedAt: string | null,
readonly text: string | null,
};
export type DashboardButtonStatus = 'rest' | 'busy' | 'done' | 'failed';
export type DashboardCardBlockData = {
type: 'card',
readonly blocks: (DashboardSideBySideBlockData| DashboardCardBlockData| DashboardHeadingBlockData| DashboardTextBlockData| DashboardNumberBlockData| DashboardBarsBlockData| DashboardProgressBlockData| DashboardTableBlockData| DashboardListBlockData| DashboardFactsBlockData| DashboardCodeBlockData| DashboardFileBlockData| DashboardTrendBlockData| DashboardButtonBlockData| DashboardUnsupportedBlockData)[],
readonly title: string | null,
};
export type DashboardCodeBlockData = {
type: 'code',
readonly text: string,
readonly title: string | null,
readonly firstLine: number | null,
readonly marked: number[],
};
export type DashboardColumnData = {
readonly key: string,
readonly label: string,
readonly type: DashboardValueType,
};
export type DashboardFactData = {
readonly label: string,
readonly value: string | number,
readonly type: DashboardValueType,
};
export type DashboardFactsBlockData = {
type: 'facts',
readonly items: DashboardFactData[],
readonly title: string | null,
};
export type DashboardFileBlockData = {
type: 'file',
readonly path: string,
readonly line: number | null,
};
export type DashboardHeadingBlockData = {
type: 'heading',
readonly text: string,
};
export type DashboardHistoryData = {
readonly numbers: Record<string, Record<string, number>>,
};
export type DashboardListBlockData = {
type: 'list',
readonly items: DashboardListItemData[],
readonly title: string | null,
};
export type DashboardListItemData = {
readonly title: string,
readonly note: string | null,
readonly tone: DashboardTone | null,
readonly open: string | null,
};
export type DashboardNumberBlockData = {
type: 'number',
readonly label: string,
readonly value: number | string | null,
readonly note: string | null,
readonly since: string | null,
readonly tone: DashboardTone | null,
readonly open: string | null,
};
export type DashboardPointData = {
readonly day: string,
readonly value: number,
};
export type DashboardProgressBlockData = {
type: 'progress',
readonly items: DashboardProgressData[],
readonly title: string | null,
};
export type DashboardProgressData = {
readonly label: string,
readonly value: number,
readonly of: number,
readonly tone: DashboardTone | null,
readonly open: string | null,
};
export type DashboardSideBySideBlockData = {
type: 'row',
readonly blocks: (DashboardSideBySideBlockData| DashboardCardBlockData| DashboardHeadingBlockData| DashboardTextBlockData| DashboardNumberBlockData| DashboardBarsBlockData| DashboardProgressBlockData| DashboardTableBlockData| DashboardListBlockData| DashboardFactsBlockData| DashboardCodeBlockData| DashboardFileBlockData| DashboardTrendBlockData| DashboardButtonBlockData| DashboardUnsupportedBlockData)[],
};
export type DashboardTabData = {
readonly label: string,
readonly href: string,
readonly isOpen: boolean,
};
export type DashboardTableBlockData = {
type: 'table',
readonly columns: DashboardColumnData[],
readonly entries: Record<string, string | number | null>[],
readonly title: string | null,
readonly isSortable: boolean,
};
export type DashboardTextBlockData = {
type: 'text',
readonly html: string,
};
export type DashboardTone = 'neutral' | 'good' | 'warn' | 'danger';
export type DashboardTrendBlockData = {
type: 'trend',
readonly points: DashboardPointData[],
readonly title: string | null,
readonly isLessBetter: boolean,
};
export type DashboardUnsupportedBlockData = {
type: 'unsupported',
};
export type DashboardValueType = 'text' | 'number' | 'date' | 'path';
export type FindingAgentData = {
readonly value: string,
readonly label: string,
readonly mark: DriverMarkData,
};
export type FindingChoiceData = {
readonly value: string,
readonly label: string,
readonly count: number,
readonly skill: string | null,
};
export type FindingCodeData = {
readonly path: string,
readonly text: string | null,
readonly names: string[],
};
export type FindingFileData = {
readonly path: string,
readonly folder: string,
readonly count: number,
readonly firstId: string,
readonly rules: FindingChoiceData[],
readonly task: FindingTaskData | null,
};
export type FindingFilterData = {
readonly rules: string[],
readonly folder: string | null,
readonly name: string | null,
readonly isNew: boolean,
};
export type FindingGroupData = {
readonly value: string,
readonly label: string,
readonly count: number,
readonly new: number,
readonly gone: number | null,
};
export type FindingLineData = {
readonly id: string,
readonly line: number,
readonly rule: string,
readonly isNew: boolean,
readonly name: string | null,
};
export type FindingListData = {
readonly pluginId: string,
readonly runId: string,
readonly title: string,
readonly count: number,
readonly total: number,
readonly filter: FindingFilterData,
readonly rule: FindingRuleData | null,
readonly files: FindingFileData[],
readonly fileCount: number,
readonly folders: FindingGroupData[],
readonly firstId: string | null,
readonly open: OpenFindingData | null,
};
export type FindingLocationData = {
readonly id: string,
readonly path: string,
readonly line: number,
readonly rule: string,
};
export type FindingMarkData = {
readonly id: string,
readonly line: number,
readonly code: string,
readonly rule: string,
readonly isListed: boolean,
readonly isNew: boolean,
readonly text: string | null,
};
export type FindingOverviewData = {
readonly runId: string,
readonly endedAt: string | null,
readonly totals: FindingTotalsData,
readonly filter: FindingFilterData,
readonly listed: number,
readonly listedFiles: number,
readonly isByFile: boolean,
readonly ruleChoices: FindingChoiceData[],
readonly folderChoices: FindingChoiceData[],
readonly byRule: FindingGroupData[],
readonly byFolder: FindingGroupData[],
readonly newest: FindingLocationData[],
readonly all: FindingLocationData[],
readonly files: FindingFileData[],
};
export type FindingRuleData = {
readonly code: string,
readonly name: string,
readonly meaning: string | null,
readonly repair: string | null,
readonly skill: string | null,
readonly wrong: string | null,
readonly right: string | null,
readonly count: number,
readonly files: number,
readonly new: number,
readonly gone: number | null,
};
export type FindingTaskData = {
readonly number: number,
readonly holder: string | null,
readonly href: string | null,
};
export type FindingTaskResource = {
readonly id: string,
readonly pluginId: string,
readonly projectId: string,
readonly taskId: string,
readonly paths: string[],
readonly createdAt: string,
readonly updatedAt: string,
readonly root: PluginResource | null,
};
export type FindingTotalsData = {
readonly findings: number,
readonly files: number,
readonly rules: number,
readonly new: number | null,
readonly gone: number | null,
};
export type FolderList = 'checked' | 'left_out';
export type GiveFindingsData = {
readonly title: string,
readonly agent: string,
readonly isPerFile: boolean,
readonly rules: string[],
readonly folder: string | null,
readonly name: string | null,
readonly isNew: boolean,
readonly paths: string[],
readonly findings: string[],
};
export type GivePluginReviewData = {
readonly summary: string,
readonly remarks: ReviewRemarkData[],
};
export type ListChangeData = {
readonly added: string[],
readonly removed: string[],
};
export type OpenFindingData = {
readonly id: string,
readonly path: string,
readonly line: number,
readonly isNew: boolean,
readonly text: string | null,
readonly rule: FindingRuleData,
readonly position: number,
readonly count: number,
readonly previousId: string | null,
readonly nextId: string | null,
readonly nextFileId: string | null,
readonly marks: FindingMarkData[],
};
export type OpenedFindingFileData = {
readonly path: string,
readonly lines: FindingLineData[],
};
export type PendingCopy = {
readonly pluginId: string,
readonly projectPluginId: string,
readonly toolName: string,
readonly input: Record<string, any>,
readonly actorId: string,
readonly baseFolder: string | null,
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
listing: PluginListingData,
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
export type PluginCheckLineData = {
readonly id: string,
readonly at: string,
readonly count: number,
readonly href: string,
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
readonly claimedUntil: string | null,
readonly snapshotFolder: string | null,
readonly snapshotDigest: string | null,
readonly head: string | null,
readonly coverage: CheckCoverageData,
readonly reason: string | null,
readonly endedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly checkKey: string,
readonly trigger: CheckTrigger,
readonly checkoutScope: CheckoutScope,
readonly startedAt: string | null,
readonly filesChecked: number,
readonly filesTotal: number,
readonly waitsFor: CheckWaitReason | null,
readonly snapshotDirty: Record<string | number, any> | null,
readonly findings: PluginFindingResource[],
readonly release: PluginReleaseResource | null,
readonly root: PluginResource | null,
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
readonly tools: PluginToolData[],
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
export type PluginDashboardResource = {
readonly id: string,
readonly pluginId: string,
readonly projectPluginId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly projectPlugin: ProjectPluginResource | null,
readonly root: PluginResource | null,
};
export type PluginFactData = {
readonly label: string,
readonly lines: string[],
};
export type PluginFileListResource = {
readonly id: string,
readonly pluginId: string,
readonly projectPluginId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly projectPlugin: ProjectPluginResource | null,
readonly root: PluginResource | null,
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
readonly root: PluginCheckRunResource | null,
};
export type PluginFindingsPage = {
list: FindingListData,
code?: FindingCodeData | null,
canGive: boolean,
tasksLimit: number,
agents?: FindingAgentData[],
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginFolderData = {
readonly pattern: string,
readonly count: number | null,
readonly isGone: boolean,
};
export type PluginFolderOfferData = {
readonly pattern: string,
readonly count: number,
readonly isListed: boolean,
};
export type PluginFoldersData = {
readonly filesCount: number | null,
readonly isLooking: boolean,
readonly checked: PluginFolderData[],
readonly leftOut: PluginFolderData[],
readonly search: PageActionData | null,
readonly failure: string | null,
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
export type PluginListFilter = 'all' | 'in_use' | 'unused';
export type PluginListItemData = {
readonly version: string,
readonly projects: string,
readonly state: StateLabelData,
readonly step: PluginStepData | null,
readonly updateLabel: string | null,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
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
readonly isPartial: boolean,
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
folderOffers?: PluginFolderOfferData[],
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginProposalCardData = {
readonly proposal: PluginProposalData,
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
};
export type PluginProposalData = {
readonly reason: string,
readonly source: string,
readonly rights: string[],
readonly notices: string[],
readonly load: PageActionData | null,
readonly approve: PageActionData | null,
readonly review: PageActionData | null,
readonly refuse: PageActionData | null,
};
export type PluginProposalResource = {
readonly id: string,
readonly actorId: string,
readonly projectId: string | null,
readonly releaseId: string | null,
readonly sourceType: PluginSourceType,
readonly sourceLocation: string,
readonly sourceRevision: string | null,
readonly commit: string | null,
readonly reason: string,
readonly isReleaseNew: boolean,
readonly status: PluginProposalStatus,
readonly failure: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly replacedByVersion: string | null,
readonly release: PluginReleaseResource | null,
};
export type PluginProposalStatus = 'waiting' | 'approved' | 'refused' | 'failed' | 'replaced';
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
readonly updateCheck: PluginUpdateCheckData | null,
readonly contextMenu: MenuReferenceData | null,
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
readonly revoke: PageActionData | null,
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
readonly manifest: Record<string, any>,
readonly capabilities: string[],
readonly approvedAt: string | null,
readonly revokedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly sourceType: PluginSourceType,
readonly sourceLocation: string,
readonly sourceRevision: string | null,
readonly root: PluginResource | null,
};
export type PluginReleaseStatus = 'staged' | 'approved' | 'revoked';
export type PluginResource = {
readonly id: string,
readonly actorId: string,
readonly key: string,
readonly source: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly checkRuns: PluginCheckRunResource[],
readonly dashboards: PluginDashboardResource[],
readonly findingTasks: FindingTaskResource[],
readonly newestCheckRun: PluginCheckRunResource | null,
readonly projectPlugins: ProjectPluginResource[],
readonly releases: PluginReleaseResource[],
readonly reviews: PluginReviewResource[],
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
export type PluginReviewResource = {
readonly id: string,
readonly pluginId: string,
readonly runId: string,
readonly actorId: string,
readonly agentActorId: string,
readonly inboxId: string,
readonly model: string,
readonly minutes: ReviewTime,
readonly state: ReviewStatus,
readonly remarks: ReviewRemarkData[],
readonly summary: string | null,
readonly endedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: PluginResource | null,
readonly run: PluginCheckRunResource | null,
};
export type PluginRightData = {
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
};
export type PluginRunActionsData = {
readonly cancelHref: string | null,
readonly retryHref: string | null,
readonly projectHref: string | null,
readonly reviewHref: string | null,
readonly canGive: boolean,
readonly checkoutHref: string | null,
};
export type PluginRunLineData = {
readonly id: string,
readonly state: StateLabelData,
readonly at: string,
readonly by: string,
readonly reach: string,
readonly href: string,
};
export type PluginRunPage = {
run: PluginRunPageData,
findings: FindingOverviewData | null,
review: PluginRunReviewData | null,
opened?: OpenedFindingFileData | null,
tasksLimit: number,
agents?: FindingAgentData[],
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PluginRunPageData = {
readonly pluginId: string,
readonly runId: string,
readonly outcome: PluginOutcomeData,
readonly times: PluginRunTimesData,
readonly progress: CheckProgressData | null,
readonly filesLabel: string | null,
readonly stage: string | null,
readonly copyPercentage: number | null,
readonly rules: CheckProgressData,
readonly files: CheckProgressData,
readonly missedFolders: string[],
readonly coverage: PluginCoverageData | null,
readonly lastChecks: PluginCheckLineData[],
readonly facts: PluginFactData[],
readonly details: PluginFactData[],
readonly actions: PluginRunActionsData,
};
export type PluginRunReviewData = {
readonly id: string,
readonly state: ReviewStatus,
readonly label: StateLabelData,
readonly agent: string,
readonly model: string,
readonly time: string,
readonly at: string,
readonly summary: string | null,
readonly remarks: ReviewRemarkData[],
readonly stopHref: string | null,
readonly chatHref: string | null,
};
export type PluginRunTimesData = {
readonly queuedAt: string,
readonly startedAt: string | null,
readonly endedAt: string | null,
};
export type PluginSection = 'needs_you' | 'installed';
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
export type PluginStepData = {
readonly label: string,
readonly href: string,
};
export type PluginTarget = {
readonly pluginId: string,
readonly name: string,
readonly tools: undefined[],
};
export type PluginToolCaller = {
readonly actorId: string,
readonly projectId: string,
readonly actorIdsAtWork: string[],
readonly copyMounts: Mount[],
readonly data: MountSource | null,
readonly memory: MountSource | null,
};
export type PluginToolData = {
readonly name: string,
readonly title: string,
readonly description: string,
};
export type PluginToolRun = 'now' | 'process';
export type PluginUpdateCheck = {
readonly key: string,
readonly status: PluginUpdateStatus,
readonly at: string,
};
export type PluginUpdateCheckData = {
readonly action: PageActionData,
readonly isChecking: boolean,
readonly isReady: boolean,
readonly label: string | null,
readonly checkedAt: string | null,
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
export type PluginUpdateStatus = 'checking' | 'up_to_date' | 'ready' | 'unreachable' | 'refused';
export type PluginWayData = {
readonly label: string,
readonly icon: Icon,
readonly href: string,
readonly isChosen: boolean,
};
export type PluginsIndexPage = {
isOwner: boolean,
ownerName: string | null,
included: PluginOfferData[],
stageHref: string,
addHref: string,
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
export type PluginsPageLayout = {
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PressedButtonData = {
readonly id: string,
readonly key: string,
readonly startedAt: string,
readonly checkRunId: string | null,
readonly endedAt: string | null,
readonly text: string | null,
readonly hasFailed: boolean,
};
export type ProjectDashboardData = {
readonly pluginName: string,
readonly projectName: string,
readonly href: string,
readonly wideHref: string,
readonly tabs: DashboardTabData[],
readonly title: string | null,
readonly parents: BreadcrumbData[],
readonly blocks: (DashboardSideBySideBlockData| DashboardCardBlockData| DashboardHeadingBlockData| DashboardTextBlockData| DashboardNumberBlockData| DashboardBarsBlockData| DashboardProgressBlockData| DashboardTableBlockData| DashboardListBlockData| DashboardFactsBlockData| DashboardCodeBlockData| DashboardFileBlockData| DashboardTrendBlockData| DashboardButtonBlockData| DashboardUnsupportedBlockData)[],
readonly madeAt: string | null,
readonly newerCheckAt: string | null,
readonly busySince: string | null,
readonly failure: string | null,
readonly refreshHref: string | null,
};
export type ProjectDashboardPage = {
dashboard: ProjectDashboardData,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProjectFolders = {
readonly checked: string[],
readonly leftOut: string[],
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
readonly checkLabel: string,
readonly switchHref: string | null,
readonly startHref: string | null,
readonly updateHref: string | null,
readonly settings: ProjectPluginSettingsFormData,
readonly folders: PluginFoldersData,
readonly runs: PluginRunLineData[],
readonly release: ProjectPluginReleaseData,
readonly review: ProjectPluginReviewFormData | null,
readonly access: ProjectPluginAccessFormData | null,
};
export type ProjectPluginReleaseData = {
readonly version: string,
readonly previous: string | null,
readonly restore: PageActionData | null,
readonly update: PluginLineData | null,
};
export type ProjectPluginResource = {
readonly id: string,
readonly pluginId: string,
readonly releaseId: string,
readonly projectId: string,
readonly checkoutId: string | null,
readonly previousReleaseId: string | null,
readonly state: ProjectPluginState,
readonly grantRevision: number,
readonly settings: Record<string, any>,
readonly createdAt: string,
readonly updatedAt: string,
readonly permissions: string[],
readonly managersMayUpdate: boolean,
readonly previousSettings: Record<string, any>,
readonly previousPermissions: string[],
readonly eligiblePaths: string[],
readonly checkRuns: CheckRuns,
readonly leftOutPaths: string[],
readonly dashboard: PluginDashboardResource | null,
readonly fileList: PluginFileListResource | null,
readonly previousRelease: PluginReleaseResource | null,
readonly release: PluginReleaseResource | null,
readonly root: PluginResource | null,
};
export type ProjectPluginReviewData = {
readonly isAllowed: boolean,
readonly account: string,
readonly model: string,
readonly effort: string,
readonly time: ReviewTime,
readonly seenRevision: number,
};
export type ProjectPluginReviewFormData = {
readonly isAllowed: boolean,
readonly href: string,
readonly account: string,
readonly model: string,
readonly effort: string,
readonly time: string,
readonly accounts: ReviewAccountData[],
readonly times: ReviewChoiceData[],
};
export type ProjectPluginSettingsFormData = {
readonly checkRuns: CheckRuns,
readonly wholeRuns: RunSchedule,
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
export type RemarkWeight = 'high' | 'medium' | 'low';
export type RestoreProjectPluginData = {
readonly seenRevision: number,
};
export type ReviewAccountData = {
readonly value: string,
readonly label: string,
readonly models: ReviewChoiceData[],
readonly efforts: ReviewChoiceData[],
readonly model: string,
readonly effort: string,
};
export type ReviewChatData = {
readonly agentActorId: string,
readonly inboxId: string,
};
export type ReviewChoiceData = {
readonly value: string,
readonly label: string,
};
export type ReviewConsentData = {
readonly accountId: string,
readonly model: string,
readonly effort: string,
readonly time: ReviewTime,
readonly grantRevision: number,
};
export type ReviewRemarkData = {
readonly path: string,
readonly line: number,
readonly text: string,
readonly weight: RemarkWeight,
};
export type ReviewStatus = 'running' | 'given' | 'cancelled' | 'late';
export type ReviewTime = 5 | 15 | 30;
export type RunReach = 'changes' | 'project' | 'folders';
export type RunSchedule = 'never' | 'weekly' | 'daily';
export type ScanStage = 'reading' | 'judging';
export type ScanStep = {
readonly stage: ScanStage,
readonly percentage: number,
};
export type ScheduleAdvisoryCheckData = {
readonly runId: string,
readonly projectId: string,
readonly checkKey: string,
readonly grantRevision: number,
readonly checkoutScope: CheckoutScope,
readonly checkoutId: string | null,
};
export type SkippedRuleData = {
readonly rule: string | null,
readonly file: string | null,
readonly reason: string | null,
readonly detail: string | null,
};
export type SnapshotResult = 'captured' | 'changing' | 'unsupported-source' | 'unavailable' | 'too-large';
export type StagePluginReleaseData = {
readonly source: PluginSourceType,
readonly location: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type StartedReviewData = {
readonly id: string,
readonly actorId: string,
readonly agentActorId: string,
readonly inboxId: string,
readonly model: string,
readonly minutes: ReviewTime,
};
export type StateLabelData = {
readonly label: string,
readonly tone: StateTone,
};
export type ToolOutcome = {
readonly text: string,
readonly hasFailed: boolean,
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
readonly wholeRuns: RunSchedule,
readonly leftOutPaths: string[],
};
export const beforePluginConditionLimits = {
    "tool": 160,
    "key": 80
}
export const createPluginProposalLimits = {
    "location": 380,
    "reason": 500,
    "revision": 120
}
export const giveFindingsLimits = {
    "title": 200,
    "agent": 191,
    "rules": 250,
    "paths": 500,
    "findings": 500
}
export const givePluginReviewLimits = {
    "summary": 2000,
    "remarks": 100
}
export const projectPluginReviewLimits = {
    "account": 26,
    "model": 64,
    "effort": 16
}
export const reviewRemarkLimits = {
    "path": 500,
    "text": 1000
}
export const scheduleAdvisoryCheckLimits = {
    "projectId": 26,
    "checkKey": 64,
    "checkoutId": 26
}
export const stagePluginReleaseLimits = {
    "location": 380,
    "revision": 120
}
export const updateProjectPluginLimits = {
    "reviewedDigest": 80
}
export const updateProjectPluginSettingsLimits = {
    "settings": 50,
    "eligiblePaths": 50,
    "leftOutPaths": 50
}
