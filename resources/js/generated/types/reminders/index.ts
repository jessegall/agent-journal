import { Icon, ItemMark, ListResultsData, ListFrameData, ListFiltersData } from '../core';
import { RecordMenuTargetData } from '../shell';
export type ReminderListItemData = {
readonly dueAt: string,
readonly state: string,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string | null,
readonly icon: Icon | null,
readonly mark: ItemMark | null,
readonly markLabel: string | null,
readonly groupLabel?: string,
readonly contextMenu?: RecordMenuTargetData,
};
export type ReminderResource = {
readonly id: string,
readonly title: string,
readonly dueAt: string,
readonly status: ReminderStatus,
readonly createdAt: string | null,
readonly updatedAt: string | null,
actorType: string,
actorId: string,
};
export type ReminderStatus = 'open' | 'done' | 'cancelled';
export type RemindersPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
