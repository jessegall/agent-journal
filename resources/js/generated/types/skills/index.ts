import { PageActionData, CreationFormData, EditorTextData, ReaderTitleExtensionData, ChildScreenTabData, TextWordsOfferData, PagePanelData, BreadcrumbData, EditorDetailData, ShippedPartData, EditorVersionData, Icon, IconStatus, MenuReferenceData, DriverMarkData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, ReaderTextPartData, ReaderSectionPartData, BadgeData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData } from '../core';
import { CommentPanelData } from '../comments';
export type CreateSkillData = {
readonly name: string,
readonly description: string,
readonly body: string,
readonly isRequired: boolean,
};
export type ShippedSkillData = {
readonly key: string,
readonly skill: CreateSkillData,
};
export type SkillActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type SkillCommentsPage = {
comments: CommentPanelData,
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillDetailsPage = {
details: EditorDetailData[],
originals?: ShippedPartData[],
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillEditorPageLayout = {
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillHistoryPage = {
versions: EditorVersionData[],
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillListFilter = 'all' | 'required' | 'changed' | 'removed';
export type SkillListItemData = {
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
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
};
export type SkillMarkData = {
readonly html: string,
};
export type SkillPanelPageLayout = {
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillReaderData = {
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
readonly image: string | null,
};
export type SkillReadingData = {
readonly id: string,
readonly number: number,
readonly name: string,
readonly body: string,
};
export type SkillResource = {
readonly id: string,
readonly actorId: string,
readonly textActorId: string | null,
readonly drafterId: string | null,
readonly number: number,
readonly name: string,
readonly description: string,
readonly body: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isRequired: boolean,
readonly textDigest: string | null,
readonly folderName: string,
readonly textVersion: number,
readonly shippedKey: string | null,
readonly shippedDigests: Record<string | number, any>,
readonly offeredDigests: Record<string | number, any>,
readonly changedParts: Record<string | number, any>,
readonly replacedParts: Record<string | number, any>,
readonly removedAt: string | null,
readonly revisions: SkillRevisionResource[] | null,
readonly shippedDigest: string | null,
};
export type SkillRevisionPage = {
versions: EditorVersionData[],
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillRevisionResource = {
readonly id: string,
readonly skillId: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly body: string,
readonly description: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: SkillResource | null,
};
export type SkillShowPage = {
text: EditorTextData,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SkillsIndexPage = {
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
export type SkillsPageLayout = {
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
export type UpdateSkillData = {
readonly name?: string,
readonly description?: string,
readonly body?: string,
readonly isRequired?: boolean,
readonly textVersion?: number,
};
export const createSkillLimits = {
    "name": 120,
    "description": 400
}
export const updateSkillLimits = {
    "name": 120,
    "description": 400
}
