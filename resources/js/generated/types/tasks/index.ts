import { ListResultsData, ListFrameData, ListFiltersData, RecordReaderData } from '../core';
export type ActorTasksPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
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
export type TaskListFilter = '' | 'open' | 'done';
export type TaskLogResource = {
readonly id: string,
readonly taskId: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly isImportant: boolean,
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
selectedKey: string | null,
};
export type TaskStatus = 'open' | 'started' | 'blocked' | 'testing' | 'completed' | 'cancelled';
export type TaskStatusAction = 'start' | 'finish' | 'block' | 'cancel';
export type TasksIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type TasksPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateTaskData = {
readonly title?: string,
readonly brief?: string,
readonly status?: TaskStatus,
readonly outcome?: string,
};
