import { ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData, PageActionData, CreationFormData, Icon, ReaderStateData, ReaderFieldData, ReaderSectionData, RecordReaderData } from '../core';
export type ActorTasksPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type CreateTaskData = {
readonly title: string,
readonly brief: string,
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
export type TaskListFilter = '' | 'open' | 'done';
export type TaskListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly hasActions: boolean,
readonly actions: PageActionData[],
};
export type TaskLogResource = {
readonly id: string,
readonly taskId: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly isImportant: boolean,
};
export type TaskReaderData = {
readonly title: string,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly primaryActions: PageActionData[],
readonly secondaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly sections: ReaderSectionData[],
};
export type TaskResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly brief: string,
readonly status: TaskStatus,
readonly outcome: string | null,
};
export type TaskShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type TaskStatus = 'open' | 'started' | 'blocked' | 'testing' | 'completed' | 'cancelled';
export type TaskStatusAction = 'start' | 'finish' | 'block' | 'cancel';
export type TasksIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type TasksPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type UpdateTaskData = {
readonly title?: string,
readonly brief?: string,
readonly status?: TaskStatus,
readonly outcome?: string,
};
