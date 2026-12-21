import { RecordReaderData, BreadcrumbData, PanelItemData, PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, EditorTextData, ChildScreenTabData, PagePanelData, EditorDetailData, ListItemGroupData, ReaderSettingData, MenuData, ReaderFieldData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData } from '../core';
import { ChatSwitcherData, ChatPinData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, AgentMessageStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
import { AgentStartsData } from '../agents';
import { CommentPanelData } from '../comments';
export type ChatDocumentPage = {
record?: RecordReaderData,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
agentStarts?: AgentStartsData | null,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatDocumentsPage = {
items: PanelItemData[],
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
agentStarts?: AgentStartsData | null,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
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
export type DocumentCommentsPage = {
comments?: CommentPanelData,
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DocumentDetailsPage = {
details?: EditorDetailData[],
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DocumentEditorPageLayout = {
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DocumentHistoryPage = {
versions: unknown | unknown[],
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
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
readonly section: string | null,
};
export type DocumentPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly settings: ReaderSettingData[],
readonly number: number | null,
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
export type DocumentPanelPageLayout = {
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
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
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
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
readonly drafterId: string | null,
readonly number: number,
readonly title: string,
readonly abstract: string | null,
readonly body: string | null,
readonly status: DocumentStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly textVersion: number,
readonly revisions: DocumentRevisionResource[],
};
export type DocumentRevisionPage = {
versions: unknown | unknown[],
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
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
export type DocumentScope = 'abstract' | 'chapters' | 'chapter' | 'lines' | 'whole';
export type DocumentShowPage = {
text?: EditorTextData,
title: string,
panels: ChildScreenTabData[],
quotePanel?: ChildScreenTabData | null,
panel?: PagePanelData,
breadcrumbs: BreadcrumbData[],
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
breadcrumbs: BreadcrumbData[],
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
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ReadDocumentData = {
readonly scope: DocumentScope,
readonly chapter: string | null,
readonly fromLine: number | null,
readonly toLine: number | null,
};
export type UpdateDocumentData = {
readonly title?: string,
readonly abstract?: string,
readonly body?: string,
readonly status?: DocumentStatus,
readonly textVersion?: number,
};
