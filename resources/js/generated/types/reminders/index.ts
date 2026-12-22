import { PageActionData, CreationFormData, Icon, IconStatus, MenuReferenceData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, ReaderTextPartData, ReaderSectionPartData, BadgeData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData } from '../core';
export type CreateReminderData = {
readonly title: string,
readonly dueAt: string,
};
export type ReminderActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ReminderListFilter = 'all' | 'waiting' | 'done';
export type ReminderListItemData = {
readonly dueAt: string,
readonly state: string,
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
export type ReminderReaderData = {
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
export type ReminderResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly dueAt: string,
readonly status: ReminderStatus,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ReminderShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
detail?: ListDetailData | null,
selectedKey?: string | null,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type ReminderStatus = 'waiting' | 'done' | 'cancelled';
export type RemindersIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
detail?: ListDetailData | null,
selectedKey?: string | null,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type RemindersPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
detail?: ListDetailData | null,
selectedKey?: string | null,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type UpdateReminderData = {
readonly title?: string,
readonly dueAt?: string,
readonly status?: ReminderStatus,
};
