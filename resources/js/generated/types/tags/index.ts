import { ReaderSectionData, PageLinkData, PageComponentData, Icon, IconStatus, MenuReferenceData, PageActionData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, ReaderTextPartData, ReaderSectionPartData, BadgeData, ReaderTitleExtensionData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData } from '../core';
export type TagChoiceData = {
readonly id: string,
readonly name: string,
readonly count: number,
};
export type TagChoicesPropsData = {
tagChoices?: TagChoiceData[],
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
export type TagListItemData = {
readonly count: number,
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
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
};
export type TagReaderData = {
readonly title: string,
readonly icon?: Icon,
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
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly titleExtensions?: ReaderTitleExtensionData[],
};
export type TagRecordsData = {
readonly records: string[],
readonly name: string,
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
export type TagShowPage = {
reader: RecordReaderData,
groups: TagGroupData[],
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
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
export type TagsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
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
};
