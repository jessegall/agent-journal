import { RecordReaderData, ListPageItemData, PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData } from '../core';
import { ChatChoicesData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, ChatAgentActivityData, ChatAgentTextData, MarkDialogData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
export type ChatDocumentPage = {
record?: RecordReaderData,
chatChoices?: ChatChoicesData,
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
markDialog?: MarkDialogData,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
hasTopBar: boolean,
};
export type ChatDocumentsPage = {
items: ListPageItemData[],
chatChoices?: ChatChoicesData,
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
markDialog?: MarkDialogData,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
hasTopBar: boolean,
};
export type CreateDocumentData = {
readonly title: string,
readonly abstract: string | null,
readonly body: string | null,
};
export type DocumentAction = 'settle' | 'reopen';
export type DocumentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type DocumentCardData = {
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
};
export type DocumentChapterData = {
readonly chapter: number,
readonly heading: string,
readonly level: number,
readonly fromLine: number,
readonly toLine: number,
};
export type DocumentListFilter = 'all' | 'open' | 'settled';
export type DocumentListItemData = {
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
};
export type DocumentPart = 'abstract' | 'chapters' | 'chapter' | 'lines' | 'whole';
export type DocumentReaderData = {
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
};
export type DocumentReadingData = {
readonly document: number,
readonly title: string,
readonly status: DocumentStatus,
readonly lineCount: number,
readonly abstract: string | null,
readonly fromLine: number | null,
readonly toLine: number | null,
readonly text: string | null,
readonly chapters: DocumentChapterData[],
};
export type DocumentResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly abstract: string | null,
readonly body: string | null,
readonly status: DocumentStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly newestRevisions: DocumentRevisionResource[],
readonly revisions: DocumentRevisionResource[],
};
export type DocumentRevisionPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type DocumentRevisionResource = {
readonly id: string,
readonly documentId: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly abstract: string | null,
readonly body: string | null,
readonly createdAt: string,
readonly root: DocumentResource | null,
};
export type DocumentShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type DocumentStatus = 'open' | 'settled';
export type DocumentsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type DocumentsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ReadDocumentData = {
readonly part: DocumentPart,
readonly chapter: string | null,
readonly fromLine: number | null,
readonly toLine: number | null,
};
export type UpdateDocumentData = {
readonly title?: string,
readonly abstract?: string,
readonly body?: string,
readonly status?: DocumentStatus,
};
