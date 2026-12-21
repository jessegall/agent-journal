import { RecordReaderData, BreadcrumbData, PanelItemData, ReaderLineData, PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, ListItemGroupData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData } from '../core';
import { ChatSwitcherData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, AgentMessageStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
export type ChatPlanPage = {
phases?: PlanPhasesData,
record?: RecordReaderData,
chatSwitcher?: ChatSwitcherData,
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatPlansPage = {
items: PanelItemData[],
chatSwitcher?: ChatSwitcherData,
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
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
readonly progress: string,
readonly done: number,
readonly total: number,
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
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
};
export type PlanCompletedPayload = {
readonly number: number,
readonly title: string,
};
export type PlanListFilter = 'all' | 'started' | 'draft' | 'ended';
export type PlanListItemData = {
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
};
export type PlanPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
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
};
export type PlanPhasesData = {
readonly title: string,
readonly showTasksLabel: string,
readonly phases: PhaseViewData[],
readonly forms: CreationFormData[],
};
export type PlanReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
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
};
export type PlanResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly brief: string | null,
readonly status: PlanStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly taskCount: number | null,
readonly finishedTaskCount: number | null,
readonly phaseTasks: PhaseTaskResource[],
readonly phases: PhaseResource[],
};
export type PlanShowPage = {
reader?: RecordReaderData,
phases?: PlanPhasesData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PlanStatus = 'draft' | 'started' | 'completed' | 'cancelled';
export type PlanStatusAction = 'start' | 'finish' | 'cancel';
export type PlanTasksPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PlansIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PlansPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type UpdatePlanData = {
readonly title?: string,
readonly brief?: string,
readonly status?: PlanStatus,
};
