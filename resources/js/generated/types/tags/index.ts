import { PageActionData, CreationFormData, ReaderSectionData, PageLinkData, PageComponentData, Icon, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, RecordReaderData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData } from '../core';
export type AddedTagsData = {
readonly tags: string[],
readonly newTags: string[],
};
export type CreateTagData = {
readonly name: string,
};
export type JoinChoiceData = {
readonly id: string,
readonly name: string,
readonly key: string,
readonly count: number,
readonly joinedCount: number,
readonly joinHref: string,
};
export type JoinTagsData = {
readonly into: string,
};
export type TagActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type TagChoiceData = {
readonly id: string,
readonly name: string,
readonly count: number,
};
export type TagChoicesPropsData = {
tagChoices?: TagChoiceData[],
};
export type TagDialogData = {
readonly title: string,
readonly name: string,
readonly count: number,
readonly renameHref: string,
readonly choices: JoinChoiceData[],
};
export type TagGroupData = {
readonly section: ReaderSectionData,
readonly all: PageLinkData | null,
};
export type TagLineData = {
readonly record: string,
readonly tags: TagLinkData[],
readonly addHref: string,
readonly component: PageComponentData,
};
export type TagLinkData = {
readonly id: string,
readonly name: string,
readonly href: string,
readonly removeHref: string,
};
export type TagListFilter = 'all' | 'once';
export type TagListItemData = {
readonly count: number,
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
export type TagOverviewData = {
readonly tag: string,
readonly total: number,
readonly page: number,
readonly types: TaggedSortData[],
};
export type TagReaderData = {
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
export type TagRecordsData = {
readonly records: string[],
readonly names: string[],
readonly isNew: boolean,
};
export type TagResource = {
readonly id: string,
readonly actorId: string,
readonly name: string,
readonly key: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly taggedRecords: TaggedRecordResource[],
};
export type TagSection = 'used' | 'once';
export type TagShowPage = {
reader: RecordReaderData,
title: string,
groups: TagGroupData[],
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
export type TaggedRecordData = {
readonly record: string,
readonly title: string,
readonly line?: string,
};
export type TaggedRecordResource = {
readonly id: string,
readonly tagId: string,
readonly actorId: string,
readonly recordId: string,
readonly recordType: string,
readonly createdAt: string,
readonly root: TagResource | null,
};
export type TaggedSortData = {
readonly type: string,
readonly total: number,
readonly records: TaggedRecordData[],
};
export type TagsIndexPage = {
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
export type TagsPageLayout = {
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
export type UntagRecordsData = {
readonly records: string[],
readonly names: string[],
};
export const createTagLimits = {
    "name": 40
}
export const tagRecordsLimits = {
    "records": 100,
    "names": 10
}
export const untagRecordsLimits = {
    "records": 100,
    "names": 10
}
