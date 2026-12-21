import { PageActionData, CreationFormData, Icon, IconStatus, MenuReferenceData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, BreadcrumbData } from '../core';
export type CommentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type CommentListFilter = 'all' | 'threads' | 'replies';
export type CommentListItemData = {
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
export type CommentPanelData = {
readonly comments: PanelCommentData[],
readonly sendHref: string,
};
export type CommentReaderData = {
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
};
export type CommentResource = {
readonly id: string,
readonly actorId: string,
readonly parentCommentId: string | null,
readonly number: number,
readonly text: string,
readonly record: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly quote: string | null,
readonly isResolved: boolean,
readonly parentComment: CommentResource | null,
readonly replies: CommentResource[],
};
export type CommentShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CommentsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CommentsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CreateCommentData = {
readonly text: string,
readonly record: string,
readonly quote: string | null,
};
export type PanelCommentData = {
readonly key: string,
readonly authorName: string,
readonly time: string,
readonly text: string,
readonly quote: string | null,
readonly replyHref: string | null,
readonly resolveHref: string | null,
};
export type UpdateCommentData = {
readonly text?: string,
readonly record?: string,
};
