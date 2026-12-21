import { ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, PageActionData, BreadcrumbData, ReaderSectionData, RecordReaderData, PanelItemData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, ListItemGroupData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderNoticeData, ReaderOutlineData } from '../core';
import { ChatSwitcherData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, AgentMessageStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
export type ActorTasksPage = {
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
export type ChatTaskPage = {
messages: ReaderSectionData,
timeline?: TimelineData,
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
export type ChatTasksPage = {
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
export type CreateTaskData = {
readonly title: string,
readonly brief: string | null,
readonly priority: number,
readonly complexity: string | null,
readonly messages: string[],
};
export type CreateTaskLogData = {
readonly text: string,
readonly isImportant: boolean,
};
export type TaskActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type TaskCardData = {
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
export type TaskCreatedPayload = {
readonly number: number,
readonly title: string,
readonly authorId: string,
readonly status: string,
};
export type TaskListFilter = 'all' | 'open' | 'done';
export type TaskListItemData = {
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
export type TaskLogResource = {
readonly id: string,
readonly taskId: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly isImportant: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: TaskResource | null,
};
export type TaskLogView = {
readonly lineCount: number,
readonly isImportantOnly: boolean,
};
export type TaskPanelItemData = {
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
export type TaskPriority = 10 | 20 | 30 | 40;
export type TaskReaderData = {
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
export type TaskResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly brief: string | null,
readonly status: TaskStatus,
readonly outcome: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly lastLog: TaskLogResource | null,
readonly logs: TaskLogResource[] | null,
readonly priority: number,
readonly complexity: number | null,
};
export type TaskShowPage = {
reader?: RecordReaderData,
messages: ReaderSectionData,
timeline?: TimelineData,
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
export type TaskStatus = 'open' | 'started' | 'blocked' | 'testing' | 'completed' | 'cancelled';
export type TaskStatusAction = 'start' | 'finish' | 'block' | 'cancel';
export type TasksIndexPage = {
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
export type TasksPageLayout = {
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
export type TimelineData = {
readonly title: string,
readonly entries: TimelineEntryData[],
readonly count: number,
readonly isImportantOnly: boolean,
readonly nextLineCount: number | null,
readonly moreLabel: string,
readonly importantLabel: string,
readonly importantOnlyLabel: string,
readonly emptyText: string,
};
export type TimelineEntryData = {
readonly writtenAt: string,
readonly writer: string,
readonly text: string,
readonly isImportant: boolean,
};
export type UpdateTaskData = {
readonly title?: string,
readonly brief?: string,
readonly status?: TaskStatus,
readonly outcome?: string,
readonly priority?: number,
readonly complexity?: number,
};
