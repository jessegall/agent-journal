import { ListPageItemData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateNotificationData = {
readonly title: string,
readonly text: string,
readonly recipient: string,
};
export type NotificationAction = 'read' | 'unread';
export type NotificationBellData = {
readonly label: string,
readonly unreadLabel: string,
readonly href: string,
readonly seeAllLabel: string,
readonly emptyLabel: string,
};
export type NotificationBellPropsData = {
notificationBell?: NotificationBellData,
unreadNotifications?: number,
recentNotificationItems: ListPageItemData[],
};
export type NotificationListFilter = '' | 'unread';
export type NotificationResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly text: string,
readonly recipient: string,
readonly status: NotificationStatus,
};
export type NotificationShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type NotificationStatus = 'unread' | 'read';
export type NotificationsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type NotificationsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateNotificationData = {
readonly title?: string,
readonly text?: string,
readonly recipient?: string,
readonly status?: NotificationStatus,
};
