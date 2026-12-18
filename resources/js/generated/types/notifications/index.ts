import { PageActionData, CreationFormData, ListPageItemData, Icon, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type CreateNotificationData = {
readonly title: string,
readonly text: string,
readonly recipient: string,
};
export type NotificationAction = 'read' | 'unread';
export type NotificationActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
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
export type NotificationListFilter = 'all' | 'unread';
export type NotificationListItemData = {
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
export type NotificationReaderData = {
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
export type NotificationResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly text: string,
readonly recipient: string,
readonly status: NotificationStatus,
readonly createdAt: string,
readonly updatedAt: string,
};
export type NotificationShowPage = {
reader?: RecordReaderData,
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
export type NotificationStatus = 'unread' | 'read';
export type NotificationsIndexPage = {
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
export type NotificationsPageLayout = {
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
export type UpdateNotificationData = {
readonly title?: string,
readonly text?: string,
readonly recipient?: string,
readonly status?: NotificationStatus,
};
