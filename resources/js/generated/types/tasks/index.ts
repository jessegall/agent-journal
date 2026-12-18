import { ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, PageActionData, RecordReaderData, ListPageItemData, CreationFormData, Icon, ReaderStateData, RecordCardStatus, PageComponentData, RecordCardValueData, IconMark, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, TimelineData } from '../core';
import { ChatLayoutData, ChatAgentBarData, ChatEntryListData, ChatAgentActivityData, MarkDialogData, ChatDockData, ChatAgentMenuData, ChatConversationData } from '../chat';
export type ActorTasksPage = {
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
export type ChatTaskPage = {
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
export type ChatTasksPage = {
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
export type CreateTaskData = {
readonly title: string,
readonly brief: string | null,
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
readonly contextMenu: string | null,
readonly value?: RecordCardValueData,
readonly mark: IconMark | null,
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
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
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
export type TaskReaderData = {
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
readonly logs: TaskLogResource[],
};
export type TaskShowPage = {
reader?: RecordReaderData,
timeline?: TimelineData,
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
export type TaskStatus = 'open' | 'started' | 'blocked' | 'testing' | 'completed' | 'cancelled';
export type TaskStatusAction = 'start' | 'finish' | 'block' | 'cancel';
export type TaskSummary = {
readonly id: string,
readonly number: number,
readonly title: string,
readonly statusLabel: string,
readonly hasEnded: boolean,
};
export type TasksIndexPage = {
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
export type TasksPageLayout = {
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
export type UpdateTaskData = {
readonly title?: string,
readonly brief?: string,
readonly status?: TaskStatus,
readonly outcome?: string,
};
