import { PageActionData, CreationFormData, ListPageItemData, Icon, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, RecordReaderData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData } from '../core';
export type AutomatedNoticeData = {
readonly text: string,
};
export type CreateNotificationData = {
readonly title: string,
readonly text: string,
readonly recipient: string,
readonly occurrence: string | null,
readonly since: undefined | null,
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
notificationBell: NotificationBellData,
recentNotificationItems: ListPageItemData[],
};
export type NotificationListFilter = 'all' | 'unread';
export type NotificationListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type NotificationReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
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
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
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
readonly occurrence: string | null,
readonly since: string | null,
};
export type NotificationShowPage = {
reader: RecordReaderData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type NotificationStatus = 'unread' | 'read';
export type NotificationsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type NotificationsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type UpdateNotificationData = {
readonly title?: string,
readonly text?: string,
readonly recipient?: string,
readonly status?: NotificationStatus,
};
export const automatedNoticeLimits = {
    "text": 2000
}
export const createNotificationLimits = {
    "title": 200,
    "recipient": 64,
    "occurrence": 255
}
export const updateNotificationLimits = {
    "title": 200,
    "recipient": 64
}
