import { RecordReaderData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ChildCardData, ChildCardBadgeData, PageActionData, PagePanelData, BreadcrumbData, PanelListData, ReaderLineData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageLinkData, DriverMarkData, ListFactsData, ListItemGroupData, PanelItemMarkData, PanelItemFocusData, MenuData, ReaderFieldData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, BadgeData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData } from '../core';
import { WordsOfferData, MessageExtensionData, ChatSwitcherData, ChatMessageSearchData, ChatPinData, ChatLayoutData, ChatPanelData, ChatAgentBarData, ChatAgentTurnData, AgentStartsData, ChatEntryListData, ChatEntryChangesData, MissedReplyData, StartedAgentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, DockItemData, ChatAgentMenuData, ChatAgentUsageData, ChatConnectionData, ChatComposerTopData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
import { TaskStatus } from '../tasks';
export type AheadApprovalResource = {
readonly id: string,
};
export type ApprovedAhead = {
readonly approvalId: string,
readonly subject: undefined,
};
export type ChatPlanPage = {
phases: PlanPhasesData,
record: RecordReaderData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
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
export type ChatPlansPage = {
items: PanelListData,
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
export type CreatePhaseData = {
readonly title: string,
readonly goal: string,
};
export type CreatePlanData = {
readonly title: string,
readonly brief: string | null,
readonly messages: string[],
};
export type ExamplePhase = {
readonly planKey: string,
readonly position: number,
readonly firstNumber: number,
readonly statuses: TaskStatus[],
};
export type ExamplePlan = {
readonly key: string,
readonly number: number,
readonly status: PlanStatus,
readonly phases: ExamplePhase[],
};
export type PhaseOverviewData = {
readonly title: string,
readonly goal: string,
readonly progress: string,
readonly ended?: string,
readonly tasks: PlanTaskLineData[],
};
export type PhaseResource = {
readonly id: string,
readonly planId: string,
readonly position: number,
readonly title: string,
readonly goal: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly phaseTasks: PhaseTaskResource[],
readonly phaseTasksFromLast: PhaseTaskResource[],
readonly phaseTasksInOrder: PhaseTaskResource[],
readonly root: PlanResource | null,
};
export type PhaseTaskResource = {
readonly id: string,
readonly planId: string,
readonly phaseId: string,
readonly taskId: string,
readonly position: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly phase: PhaseResource | null,
readonly root: PlanResource | null,
};
export type PhaseViewData = {
readonly label: string,
readonly title: string,
readonly goal: string,
readonly progress: PlanProgressData,
readonly progressLine: string,
readonly isCurrent: boolean,
readonly isFinished: boolean,
readonly tasks: ReaderLineData[],
readonly addTask: PageActionData,
};
export type PlanActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type PlanCardData = {
readonly progress: PlanProgressData,
readonly currentTask: string | null,
readonly nextTask: string | null,
readonly yes: PlanYesData | null,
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
export type PlanCompletedPayload = {
readonly number: number,
readonly title: string,
};
export type PlanListFilter = 'all' | 'started' | 'awaiting' | 'approved' | 'draft' | 'ended';
export type PlanListItemData = {
readonly progress: PlanProgressData,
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
};
export type PlanPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
readonly version: string | null,
readonly hasEnded: boolean,
readonly noteTime: string | null,
readonly focus: PanelItemFocusData | null,
readonly lineHref: string | null,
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
};
export type PlanPhase = {
readonly id: string,
readonly title: string,
readonly goal: string,
readonly position: number,
readonly taskIds: string[],
};
export type PlanPhasesData = {
readonly title: string,
readonly showTasksLabel: string,
readonly phases: PhaseViewData[],
};
export type PlanProgressData = {
line: string,
readonly done: number,
readonly testing: number,
readonly total: number,
};
export type PlanReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
readonly emptyText?: string,
readonly foldedFacts?: string,
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
};
export type PlanResource = {
readonly id: string,
readonly actorId: string,
readonly approvedByActorId: string | null,
readonly createdInInboxId: string | null,
readonly mainActorId: string,
readonly number: number,
readonly title: string,
readonly brief: string | null,
readonly status: PlanStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly phaseTasks: PhaseTaskResource[] | null,
readonly phases: PhaseResource[] | null,
};
export type PlanShowPage = {
reader: RecordReaderData,
phases: PlanPhasesData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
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
export type PlanStanding = {
readonly plan: undefined,
readonly progress: PlanProgressData,
};
export type PlanStatus = 'draft' | 'awaiting' | 'approved' | 'started' | 'completed' | 'cancelled';
export type PlanStatusAction = 'approve' | 'back_to_draft' | 'finish' | 'cancel';
export type PlanTaskLineData = {
readonly task: string,
readonly number: number,
readonly title: string,
readonly status: string,
};
export type PlanTasksPage = {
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
export type PlanYesData = {
readonly label: string,
readonly approvedAt: string,
readonly recordLabel: string,
readonly title: string | null,
readonly href: string | null,
readonly takenBackLabel: string,
readonly withdrawnAt: string | null,
};
export type PlannedPhase = {
readonly title: string,
readonly goal: string,
readonly tasks: PlannedTask[],
};
export type PlannedPlan = {
readonly title: string,
readonly brief: string,
readonly projectId: string,
readonly phases: PlannedPhase[],
};
export type PlannedTask = {
readonly title: string,
readonly brief: string,
};
export type PlansIndexPage = {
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
export type PlansPageLayout = {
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
export type UpdatePlanData = {
readonly title?: string,
readonly brief?: string,
readonly status?: PlanStatus,
};
export const createPhaseLimits = {
    "title": 200
}
export const createPlanLimits = {
    "title": 200,
    "messages": 20
}
export const updatePlanLimits = {
    "title": 200
}
