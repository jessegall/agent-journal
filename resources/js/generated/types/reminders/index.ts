import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateReminderData = {
readonly title: string,
readonly dueAt: string,
};
export type ReminderResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly dueAt: string,
readonly status: ReminderStatus,
};
export type ReminderShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ReminderStatus = 'waiting' | 'done' | 'cancelled';
export type RemindersIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type RemindersPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateReminderData = {
readonly title?: string,
readonly dueAt?: string,
readonly status?: ReminderStatus,
};
