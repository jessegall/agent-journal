import { ListPageLayoutData, PageComponentData, ReaderPage, ChildPageTabData, LayoutMenuData, RecordCard } from '../core';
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
export type DocumentCloseResource = {
readonly id: string,
readonly documentId: string,
readonly baseRevisionNumber: number,
readonly resultRevisionNumber: number,
readonly authorType: string,
readonly authorId: string,
readonly cause: CloseCause,
readonly closerType: string | null,
readonly closerId: string | null,
readonly reason: string | null,
readonly isPublished: boolean,
readonly closedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type DocumentCommentsSectionData = {
readonly revision: string,
readonly target: string,
readonly commentAddress: string,
readonly blocks: DocumentBlockData[],
readonly threads: DocumentThreadData[],
readonly recipients: DocumentRecipientData[],
readonly feedbackAddress: string | null,
};
export type DocumentDetailsPage = {
details: RecordInspection,
target: DocumentPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type DocumentDraftResource = {
readonly id: string,
readonly documentId: string,
readonly authorType: string,
readonly authorId: string,
readonly baseRevisionNumber: number,
readonly version: number,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly openedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type DocumentFeedbackSectionData = {
readonly recipients: DocumentRecipientData[],
readonly address: string,
};
export type DocumentHistoryPage = {
history: RevisionCard[],
target: DocumentPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type DocumentLinksPage = {
links: RecordLinksSectionData,
target: DocumentPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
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
export type DocumentPageTargetData = {
readonly document: DocumentView,
readonly editing: DraftState,
readonly actions: LayoutMenuData,
readonly feedback: DocumentFeedbackSectionData,
readonly page: ReaderPage,
readonly tabs: ChildPageTabData[],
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
readonly id: string,
readonly projectId: string | null,
readonly numberGroupId: string,
readonly number: number,
readonly creatorType: string,
readonly creatorId: string,
readonly attention: AttentionStatus,
readonly currentRevisionId: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type DocumentRevisionResource = {
readonly id: string,
readonly documentId: string,
readonly numberGroupId: string,
readonly number: number,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly authorType: string,
readonly authorId: string,
readonly closedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type DocumentTextPage = {
text: DocumentTextTabData,
comments: CommentList,
target: DocumentPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type DocumentTextTabData = {
readonly isPublic: boolean,
readonly lines: DocumentCommentsSectionData,
readonly comments: RecordCommentsSectionData,
};
export type DocumentThreadData = {
readonly id: string,
readonly firstLine: number,
readonly lastLine: number,
readonly author: string,
readonly text: string,
readonly recipient?: string,
readonly readBy?: string,
};
export type DocumentView = {
readonly id: string,
readonly number: string,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly revision: string,
readonly creatorType: string,
readonly creatorId: string,
readonly attention: AttentionStatus,
readonly createdAt: string,
};
export type DocumentsIndexPage = {
layout: ListPageLayoutData,
title?: string | null,
};
export type DocumentsPageLayout = {
layout: ListPageLayoutData,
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
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly savedAt: string,
};
export type EditingStatus = 'free' | 'held_by_viewer' | 'held';
export type LibraryEntryResource = {
readonly type: string,
readonly id: string,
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
export type RecordInspection = {
readonly label: string,
readonly attention: AttentionStatus,
readonly editing: DraftState,
readonly settlements: SettlementCard[],
readonly closes: CloseCard[],
readonly links: RecordCard[],
};
export type RecordLinksSectionData = {
readonly source: string,
readonly links: RecordCard[],
};
export type RecordSettlementResource = {
readonly id: string,
readonly parentType: string,
readonly parentId: string,
readonly actorType: string,
readonly actorId: string,
readonly reason: string,
readonly revisionNumber: number | null,
readonly settledAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
target: ReportPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type ReportLinksPage = {
links: RecordLinksSectionData,
target: ReportPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type ReportPageTargetData = {
readonly report: ReportView,
readonly bodyHtml: string,
readonly page: ReaderPage,
readonly tabs: ChildPageTabData[],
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
readonly id: string,
readonly projectId: string,
readonly numberGroupId: string,
readonly number: number,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly creatorType: string,
readonly creatorId: string,
readonly filedAt: string,
readonly attention: AttentionStatus,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ReportTextPage = {
text: ReportTextTabData,
comments: CommentList,
target: ReportPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type ReportTextTabData = {
readonly isPublic: boolean,
readonly comments: RecordCommentsSectionData,
};
export type ReportView = {
readonly id: string,
readonly number: string,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly creatorType: string,
readonly creatorId: string,
readonly attention: AttentionStatus,
readonly filedAt: string,
};
export type RetainedDraftResource = {
readonly id: string,
readonly documentId: string,
readonly baseRevisionNumber: number,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly reason: string,
readonly authorType: string,
readonly authorId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
readonly bodyHtml: string,
title?: string | null,
};
export type RevisionView = {
readonly documentNumber: string,
readonly number: string,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly authorType: string,
readonly authorId: string,
readonly closedAt: string,
readonly isHistorical: boolean,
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
};
export type TextUploadResource = {
readonly id: string,
readonly projectId: string,
readonly type: UploadType,
readonly bytes: number,
readonly receivedBytes: number,
readonly nextIndex: number,
readonly expiresAt: string,
readonly sealedAt: string | null,
readonly consumedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type UploadLimit = 2097152 | 49152;
export type UploadType = 'document_body' | 'edit_replacement' | 'report_body';
