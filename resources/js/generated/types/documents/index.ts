import { NumberGroupResource, ProjectResource, ListResultsData, ListFrameData, ListFiltersData, PageComponentData, ReaderPage, ChildPageTabData, LayoutMenuData, RecordCard } from '../core';
import { CommentList, RecordCommentsSectionData } from '../comments';
export type AttentionFilter = 'active' | 'settled' | 'all';
export type AttentionStatus = 'active' | 'settled';
export type CloseCard = {
readonly cause: string,
readonly closerId: string | null,
readonly reason: string | null,
readonly baseRevision: string,
readonly resultRevision: string,
readonly isPublished: boolean,
readonly closedAt: string,
};
export type CloseCause = 'author' | 'recovery' | 'lifecycle';
export type DockSuggestion = {
readonly type: string,
readonly number: string,
readonly title: string,
readonly abstract: string,
readonly route: string,
};
export type DocumentBlockData = {
readonly type: DocumentBlockType,
readonly text: string,
readonly html: string,
readonly firstLine: number,
readonly lastLine: number,
};
export type DocumentBlockType = 'paragraph' | 'heading' | 'item' | 'code';
export type DocumentBodyData = {
readonly revision: string,
readonly blocks: DocumentBlockData[],
};
export type DocumentCloseResource = {
readonly documentId: string,
readonly baseRevisionNumber: number,
readonly resultRevisionNumber: number,
readonly cause: CloseCause,
readonly closerType: string | null,
readonly closerId: string | null,
readonly reason: string | null,
readonly isPublished: boolean,
readonly closedAt: string,
readonly document?: DocumentResource,
authorType: string,
authorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type DocumentCommentContextData = {
readonly commentAddress: string,
readonly comments: RecordCommentsSectionData,
};
export type DocumentDetailsPage = {
details: RecordInspection,
record: RecordHeaderData,
editing: DraftState,
feedbackChoices?: DocumentFeedbackSectionData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type DocumentDraftResource = {
readonly version: number,
readonly openedAt: string,
readonly document?: DocumentResource,
authorType: string,
authorId: string,
documentId: string,
baseRevisionNumber: number,
title: string,
abstract: string,
body: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type DocumentFeedbackSectionData = {
readonly recipients: DocumentRecipientData[],
readonly address: string,
};
export type DocumentHistoryPage = {
history: RevisionCard[],
record: RecordHeaderData,
editing: DraftState,
feedbackChoices?: DocumentFeedbackSectionData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type DocumentLinksPage = {
links: RecordLinksSectionData,
record: RecordHeaderData,
editing: DraftState,
feedbackChoices?: DocumentFeedbackSectionData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type DocumentListSelection = {
readonly attention: AttentionFilter,
readonly page: number,
readonly perPage: number,
readonly query: string | null,
readonly revisions: boolean,
readonly after: string | null,
};
export type DocumentPanelData = {
readonly number: string,
readonly title: string,
readonly revision: string,
readonly createdAt: string,
readonly bodyHtml: string,
};
export type DocumentPanelInput = {
readonly recordKey: string,
};
export type DocumentRecipientData = {
readonly id: string,
readonly name: string,
};
export type DocumentResource = {
readonly projectId: string | null,
readonly attention: AttentionStatus,
readonly currentRevisionId: string | null,
readonly closes: DocumentCloseResource[],
readonly closesLastFirst: DocumentCloseResource[],
readonly currentPublishedRevision?: DocumentRevisionResource,
readonly currentRevision?: DocumentRevisionResource,
readonly draft?: DocumentDraftResource,
readonly lastSettlement?: RecordSettlementResource,
readonly numberGroup?: NumberGroupResource,
readonly project?: ProjectResource,
readonly retainedDrafts: RetainedDraftResource[],
readonly revisions: DocumentRevisionResource[],
readonly settlements: RecordSettlementResource[],
creatorType: string,
creatorId: string,
numberGroupId: string,
number: number,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type DocumentRevisionResource = {
readonly documentId: string,
readonly authorType: string,
readonly authorId: string,
readonly closedAt: string | null,
readonly document?: DocumentResource,
readonly numberGroup?: NumberGroupResource,
numberGroupId: string,
number: number,
title: string,
abstract: string,
body: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type DocumentTextPage = {
documentText: DocumentBodyData,
commentContext: DocumentCommentContextData,
publicShare: boolean,
comments: CommentList,
anchoredComments?: CommentList,
record: RecordHeaderData,
editing: DraftState,
feedbackChoices?: DocumentFeedbackSectionData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type DocumentView = {
readonly revision: string,
readonly createdAt: string,
id: string,
number: string,
attention: AttentionStatus,
creatorType: string,
creatorId: string,
title: string,
abstract: string,
body: string,
};
export type DocumentsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type DocumentsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type DraftEditorSectionData = {
readonly number: string,
readonly draft: DraftView,
};
export type DraftState = {
readonly status: EditingStatus,
readonly draft?: DraftView,
readonly holder?: string,
readonly held?: DraftView,
};
export type DraftView = {
readonly documentNumber: string,
readonly token: string,
readonly version: number,
readonly baseRevisionNumber: string,
readonly savedAt: string,
title: string,
abstract: string,
body: string,
};
export type EditingStatus = 'free' | 'held_by_viewer' | 'held';
export type LibraryEntryResource = {
readonly type: string,
readonly id: string,
readonly numberGroup?: NumberGroupResource,
readonly project?: ProjectResource,
};
export type PublicationCard = {
readonly id: string,
readonly number: string,
readonly title: string,
readonly abstract: string,
readonly attention: AttentionStatus,
readonly ownerKey: string,
readonly excerpt?: string,
readonly foundIn?: string,
};
export type PublicationList = {
readonly records: PublicationCard[],
readonly page: number,
readonly hasNextPage: boolean,
readonly next: string | null,
readonly total: number,
};
export type PublicationView = 'summary' | 'body' | 'revisions' | 'comments';
export type RecordHeaderData = {
readonly number: string,
readonly attention: AttentionStatus,
readonly page: ReaderPage,
readonly tabs: ChildPageTabData[],
readonly revision?: string,
readonly actions?: LayoutMenuData,
};
export type RecordInspection = {
readonly label: string,
readonly attention: AttentionStatus,
readonly editing: DraftState,
readonly settlements: SettlementCard[],
readonly closes: CloseCard[],
readonly links: RecordCard[],
};
export type RecordLinksSectionData = {
linkUrl: string,
unlinkUrl: string,
readonly source: string,
readonly links: RecordCard[],
};
export type RecordSettlementResource = {
readonly id: string,
readonly parentType: string,
readonly parentId: string,
readonly reason: string,
readonly revisionNumber: number | null,
readonly settledAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
actorType: string,
actorId: string,
};
export type RecordShareSectionData = {
readonly reference: string,
};
export type RecordText = {
readonly label: string,
readonly revision: string,
readonly title: string,
readonly abstract: string,
readonly outline: string[],
readonly text?: string,
readonly lines?: string,
readonly continuation?: string,
};
export type RecoverDraftSectionData = {
readonly number: string,
readonly holder: string,
readonly held: DraftView,
};
export type ReportDetailsPage = {
details: RecordInspection,
record: RecordHeaderData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ReportLinksPage = {
links: RecordLinksSectionData,
record: RecordHeaderData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ReportPanelData = {
readonly number: string,
readonly title: string,
readonly filedAt: string,
readonly bodyHtml: string,
};
export type ReportPanelInput = {
readonly recordKey: string,
};
export type ReportResource = {
readonly projectId: string,
readonly filedAt: string,
readonly attention: AttentionStatus,
readonly lastSettlement?: RecordSettlementResource,
readonly numberGroup?: NumberGroupResource,
readonly project?: ProjectResource,
readonly settlements: RecordSettlementResource[],
creatorType: string,
creatorId: string,
numberGroupId: string,
number: number,
title: string,
abstract: string,
body: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ReportTextPage = {
text: string,
commentContext: RecordCommentsSectionData,
publicShare: boolean,
comments: CommentList,
record: RecordHeaderData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ReportView = {
readonly filedAt: string,
id: string,
number: string,
attention: AttentionStatus,
creatorType: string,
creatorId: string,
title: string,
abstract: string,
body: string,
};
export type RetainedDraftResource = {
readonly reason: string,
readonly document?: DocumentResource,
authorType: string,
authorId: string,
documentId: string,
baseRevisionNumber: number,
title: string,
abstract: string,
body: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type RevisionCard = {
readonly number: string,
readonly title: string,
readonly authorType: string,
readonly authorId: string,
readonly closedAt: string,
};
export type RevisionPage = {
reader: ReaderPage,
savedLabel: string,
historicalLabel: string,
emptyLabel: string,
readonly revision: RevisionView,
readonly text: string,
title?: string | null,
};
export type RevisionView = {
readonly documentNumber: string,
readonly number: string,
readonly authorType: string,
readonly authorId: string,
readonly closedAt: string,
readonly isHistorical: boolean,
title: string,
abstract: string,
body: string,
};
export type SettlementCard = {
readonly actorType: string,
readonly actorId: string,
readonly reason: string,
readonly revision: string | null,
readonly settledAt: string,
};
export type TextUploadChunkResource = {
readonly id: string,
readonly uploadId: string,
readonly position: number,
readonly encodedText: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly upload?: TextUploadResource,
};
export type TextUploadResource = {
readonly projectId: string,
readonly type: UploadType,
readonly bytes: number,
readonly receivedBytes: number,
readonly nextIndex: number,
readonly expiresAt: string,
readonly sealedAt: string | null,
readonly consumedAt: string | null,
readonly chunks: TextUploadChunkResource[],
readonly project?: ProjectResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type UploadLimit = 2097152 | 49152;
export type UploadType = 'document_body' | 'edit_replacement' | 'report_body';
