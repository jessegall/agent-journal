import { PageActionData, CreationFormData, Icon, IconStatus, MenuReferenceData, DriverMarkData, PageComponentData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, RecordReaderData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, TextWordsOfferData } from '../core';
export type CommentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type CommentDelivery = 'waiting' | 'delivered' | 'read';
export type CommentDeliveryData = {
readonly state: CommentDelivery,
readonly agentName: string,
readonly readAt: string | null,
};
export type CommentExcerptData = {
readonly id: string,
readonly writerName: string,
readonly text: string,
readonly quote: string | null,
};
export type CommentListFilter = 'all' | 'threads' | 'replies';
export type CommentListItemData = {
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
readonly isNaming?: boolean,
};
export type CommentMomentData = {
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly href: string,
readonly comment: CommentExcerptData,
readonly isUserComment: boolean,
readonly isResolved: boolean,
readonly answer: CommentExcerptData | null,
readonly component: PageComponentData,
readonly about: string,
readonly label: string,
};
export type CommentNotice = {
readonly agentActorId: string,
readonly source: string,
readonly line: string,
readonly writerId: string,
};
export type CommentPanelData = {
readonly comments: PanelCommentData[],
readonly sendHref: string,
};
export type CommentReaderData = {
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
export type CommentReceiptResource = {
readonly id: string,
readonly commentId: string,
readonly actorId: string,
readonly toldAt: string,
readonly firstReadAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: CommentResource | null,
};
export type CommentReplyData = {
readonly comment: string,
readonly from: string,
readonly at: string,
readonly quote: string | null,
readonly text: string,
};
export type CommentResource = {
readonly id: string,
readonly actorId: string,
readonly parentCommentId: string | null,
readonly messageId: string | null,
readonly number: number,
readonly text: string,
readonly record: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly quote: string | null,
readonly isResolved: boolean,
readonly quoteBefore: string | null,
readonly quoteAfter: string | null,
readonly quoteStart: number | null,
readonly parentComment: CommentResource | null,
readonly receipts: CommentReceiptResource[],
readonly replies: CommentResource[],
};
export type CommentShowPage = {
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
export type CommentTalkData = {
readonly comments: CommentPanelData,
readonly recordHref: string | null,
readonly component: PageComponentData,
readonly link: string | null,
readonly actionKey: string,
};
export type CommentThreadData = {
readonly comment: string,
readonly from: string,
readonly at: string,
readonly quote: string | null,
readonly text: string,
readonly isResolved: boolean,
readonly answers: CommentReplyData[],
};
export type CommentsIndexPage = {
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
export type CommentsPageLayout = {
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
export type CreateCommentData = {
readonly text: string,
readonly record: string,
readonly quote: string | null,
readonly quoteBefore: string | null,
readonly quoteAfter: string | null,
readonly quoteStart: number | null,
readonly messageId: string | null,
};
export type MessageCommentsData = {
readonly title: string,
readonly comments: CommentPanelData,
readonly component: PageComponentData,
};
export type PanelCommentData = {
readonly key: string,
readonly authorName: string,
readonly time: string,
readonly text: string,
readonly html: string,
readonly quote: string | null,
readonly quoteBefore: string | null,
readonly quoteAfter: string | null,
readonly quoteStart: number | null,
readonly messageId: string | null,
readonly replyHref: string | null,
readonly resolveHref: string | null,
readonly reopenHref: string | null,
readonly isResolved: boolean,
readonly delivery: CommentDeliveryData | null,
};
export type RecordCommentsData = {
readonly comments: CommentPanelData,
readonly component: PageComponentData,
readonly link: string | null,
readonly actionKey: string,
};
export type TextCommentsData = {
readonly comments: CommentPanelData,
readonly offers: TextWordsOfferData[],
readonly title: string,
readonly count: number,
readonly textComponent: PageComponentData,
readonly listComponent: PageComponentData,
readonly actionKey: string,
};
export type UpdateCommentData = {
readonly text?: string,
readonly record?: string,
readonly isResolved?: boolean,
};
export const createCommentLimits = {
    "text": 4000,
    "record": 64,
    "quote": 1000,
    "quoteBefore": 32,
    "quoteAfter": 32,
    "quoteStart": 2147483647
}
export const updateCommentLimits = {
    "text": 4000,
    "record": 64
}
