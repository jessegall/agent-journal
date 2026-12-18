import { RecordReaderData, ListPageItemData, ReaderLineData, PageActionData, CreationFormData, Icon, ReaderStateData, RecordCardStatus, PageComponentData, RecordCardValueData, IconMark, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
import { ChatLayoutData, ChatAgentBarData, ChatEntryListData, ChatAgentActivityData, MarkDialogData, ChatDockData, ChatAgentMenuData, ChatConversationData } from '../chat';
import { TaskResource } from '../tasks';
export type ChatPlanPage = {
record?: RecordReaderData,
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
markDialog?: MarkDialogData,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
hasTopBar: boolean,
};
export type ChatPlansPage = {
items: ListPageItemData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
markDialog?: MarkDialogData,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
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
readonly task: TaskResource | null,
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
readonly contextMenu: string | null,
readonly value?: RecordCardValueData,
readonly mark: IconMark | null,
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
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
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
readonly contextMenu: string | null,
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
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type PlanStatus = 'draft' | 'started' | 'completed' | 'cancelled';
export type PlanStatusAction = 'start' | 'finish' | 'cancel';
export type PlanTasksPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type PlansIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type PlansPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type UpdatePlanData = {
readonly title?: string,
readonly brief?: string,
readonly status?: PlanStatus,
};
