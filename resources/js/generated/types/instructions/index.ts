import { CommentPanelData } from '../comments';
import { EditorTextData, ChildScreenTabData, PagePanelData, BreadcrumbData, EditorDetailData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, PageActionData, ListDetailData, CreationFormData, Icon, IconStatus, MenuReferenceData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, ReaderTextPartData, ReaderSectionPartData, BadgeData } from '../core';
export type CreateUserInstructionData = {
readonly name: string,
readonly body: string,
readonly isEnabled: boolean,
};
export type InstructionCommentsPage = {
comments?: CommentPanelData,
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionDetailsPage = {
details?: EditorDetailData[],
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionEditorPageLayout = {
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionHistoryPage = {
versions: unknown | unknown[],
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionPanelPageLayout = {
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionRevisionPage = {
versions: unknown | unknown[],
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionShowPage = {
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type InstructionsIndexPage = {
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
export type InstructionsPageLayout = {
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
export type ShippedInstructionDetailsPage = {
details?: EditorDetailData[],
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type ShippedInstructionPageLayout = {
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type ShippedInstructionPanelPageLayout = {
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
};
export type ShippedInstructionShowPage = {
text?: EditorTextData,
title?: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs?: BreadcrumbData[],
hasTopBar?: boolean,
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
export type UserInstructionResource = {
readonly id: string,
readonly textActorId: string | null,
readonly drafterId: string | null,
readonly name: string,
readonly body: string,
readonly textDigest: string | null,
readonly isEnabled: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly textVersion: number,
readonly position: number,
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
readonly root: UserInstructionResource | null,
};
