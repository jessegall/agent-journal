import { RecordReaderData, ListPageItemData, PageActionData, CreationFormData, Icon, ReaderStateData, RecordCardStatus, PageComponentData, MenuReferenceData, RecordCardValueData, IconMark, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
import { ChatLayoutData, ChatAgentBarData, ChatEntryListData, ChatAgentActivityData, MarkDialogData, ChatDockData, ChatAgentMenuData, ChatConversationData } from '../chat';
export type ChatDocumentPage = {
record?: RecordReaderData,
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
markDialog?: MarkDialogData,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
hasTopBar: boolean,
};
export type ChatDocumentsPage = {
items: ListPageItemData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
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
readonly mark: IconMark | null,
};
export type DocumentListFilter = 'all' | 'open' | 'settled';
export type DocumentListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly mark: IconMark | null,
readonly markLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
};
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
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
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
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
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
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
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
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type UpdateDocumentData = {
readonly title?: string,
readonly abstract?: string,
readonly body?: string,
readonly status?: DocumentStatus,
};
