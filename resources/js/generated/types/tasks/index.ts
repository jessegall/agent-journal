import { ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, PageActionData, ListDetailData, BreadcrumbData, ReaderSectionData, RecordReaderData, PagePanelData, PanelListData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, ListItemGroupData, PanelItemSettingData, PanelItemMarkData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData, BadgeData } from '../core';
import { ChatSwitcherData, ChatPinData, ChatLayoutData, ChatPanelData, ChatAgentBarData, ChatEntryListData, ChatEntryChangesData, AgentMessageStateData, SubagentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
import { AgentStartsData } from '../agents';
export type ActorTasksPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AssignTaskData = {
readonly holder: string,
};
export type ChatTaskPage = {
messages: ReaderSectionData,
timeline: TimelineData,
record: RecordReaderData,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatTasksPage = {
currentTask: CurrentTaskData | null,
items: PanelListData,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChooseTaskProjectsData = {
readonly proposed: string[],
readonly project: string,
readonly others: string[],
};
export type CreateTaskData = {
readonly title: string,
readonly brief: string | null,
readonly priority: number,
readonly complexity: string | null,
readonly messages: string[],
readonly holder: string | null,
readonly project: string | null,
};
export type CreateTaskLogData = {
readonly text: string,
readonly isImportant: boolean,
};
export type CurrentTaskData = {
readonly key: string,
readonly agentName: string,
readonly number: number,
readonly title: string,
readonly href: string,
readonly startedAt: string | null,
readonly others: CurrentTaskLineData[],
};
export type CurrentTaskLineData = {
readonly key: string,
readonly agentName: string,
readonly number: number,
readonly title: string,
readonly href: string,
readonly startedAt: string | null,
};
export type MoveTaskData = {
readonly project: string,
};
export type ProjectTasksPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type TaskActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type TaskCardData = {
readonly line: string,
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
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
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
export type TaskNews = 'given' | 'work_over' | 'moved';
export type TaskPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly settings: PanelItemSettingData[],
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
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
export type TaskProjectChoiceResource = {
readonly id: string,
readonly actorId: string,
readonly taskChanges: Record<string, number>,
readonly createdAt: string,
readonly updatedAt: string,
};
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
readonly hasFoldedBody: boolean,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
};
export type TaskResource = {
readonly id: string,
readonly actorId: string,
readonly holderActorId: string | null,
readonly projectId: string | null,
readonly needsHolder: boolean,
readonly isProjectKnown: boolean,
readonly projectChanges: number,
readonly number: number,
readonly title: string,
readonly brief: string | null,
readonly status: TaskStatus,
readonly outcome: string | null,
readonly startedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly lastLog: TaskLogResource | null,
readonly logs: TaskLogResource[] | null,
readonly priority: number,
readonly complexity: number | null,
};
export type TaskShowPage = {
reader: RecordReaderData,
messages: ReaderSectionData,
timeline: TimelineData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type TaskStatus = 'open' | 'started' | 'blocked' | 'testing' | 'completed' | 'cancelled';
export type TaskStatusAction = 'start' | 'finish' | 'block' | 'cancel';
export type TasksIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type TasksPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type TimelineData = {
readonly title: string,
readonly entries: TimelineEntryData[],
readonly count: number,
readonly hasImportant: boolean,
readonly isImportantOnly: boolean,
readonly nextLineCount: number | null,
readonly moreLabel: string,
readonly importantLabel: string,
readonly importantOnlyLabel: string,
readonly emptyText: string,
};
export type TimelineEntryData = {
readonly id: string,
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
export type WhoseTasks = 'own' | 'subagents' | 'project' | 'others';
