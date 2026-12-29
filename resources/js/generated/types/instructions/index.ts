import { CommentPanelData } from '../comments';
import { EditorTextData, ReaderTitleExtensionData, ChildScreenTabData, TextWordsOfferData, PagePanelData, BreadcrumbData, EditorDetailData, EditorVersionData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, PageActionData, ListDetailData, CreationFormData, ShippedPartData, Icon, IconStatus, MenuReferenceData, DriverMarkData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, ReaderTextPartData, ReaderSectionPartData, BadgeData } from '../core';
export type CreateUserInstructionData = {
readonly body: string,
readonly name: string,
readonly isEnabled: boolean,
};
export type InstructionCommentsPage = {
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
export type InstructionDetailsPage = {
details: EditorDetailData[],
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
export type InstructionEditorPageLayout = {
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
export type InstructionHistoryPage = {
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
export type InstructionListFilter = 'all' | 'active' | 'proposed';
export type InstructionPanelPageLayout = {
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
export type InstructionRevisionPage = {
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
export type InstructionShowPage = {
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
export type InstructionStatus = 'proposed' | 'active' | 'refused';
export type InstructionsIndexPage = {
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
export type InstructionsPageLayout = {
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
export type ShippedInstructionActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ShippedInstructionDetailsPage = {
details: EditorDetailData[],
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
export type ShippedInstructionPageLayout = {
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
export type ShippedInstructionPanelPageLayout = {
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
export type ShippedInstructionResource = {
readonly id: string,
readonly name: string,
readonly body: string,
readonly shippedKey: string,
readonly shippedDigests: Record<string | number, any>,
readonly offeredDigests: Record<string | number, any>,
readonly changedParts: Record<string | number, any>,
readonly replacedParts: Record<string | number, any>,
readonly removedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ShippedInstructionShowPage = {
originals?: ShippedPartData[],
shippedActions?: ShippedInstructionActionsData[],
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
export type UpdateShippedInstructionData = {
readonly body: string,
};
export type UpdateUserInstructionData = {
readonly name?: string,
readonly body?: string,
readonly isEnabled?: boolean,
readonly textVersion?: number,
};
export type UserInstructionActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type UserInstructionListItemData = {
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
export type UserInstructionReaderData = {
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
export type UserInstructionResource = {
readonly id: string,
readonly textActorId: string | null,
readonly drafterId: string | null,
readonly changedInstructionId: string | null,
readonly name: string,
readonly body: string,
readonly textDigest: string | null,
readonly isEnabled: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly textVersion: number,
readonly position: number,
readonly number: number,
readonly status: InstructionStatus,
readonly changedInstruction: UserInstructionResource | null,
readonly revisions: UserInstructionRevisionResource[],
};
export type UserInstructionRevisionResource = {
readonly id: string,
readonly userInstructionId: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly body: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: UserInstructionResource | null,
};
export const createUserInstructionLimits = {
    "name": 120
}
export const updateUserInstructionLimits = {
    "name": 120
}
