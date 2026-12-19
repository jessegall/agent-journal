import { PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconMark, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, ListPageItemData } from '../core';
import { RecordCardStatus, RecordCardValueData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, ChatAgentActivityData, MarkDialogData, ChatDockData, ChatAgentMenuData, ChatConversationData } from '../chat';
import { InboxResource } from '../inboxes';
export type AnswerQuestionData = {
readonly answer: string,
};
export type CreateQuestionData = {
readonly title: string,
readonly context: string,
};
export type QuestionActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type QuestionAnswerData = {
readonly context: string,
readonly answer: string | null,
readonly answerUrl: string,
readonly isOpen: boolean,
};
export type QuestionCardData = {
readonly question: QuestionAnswerData,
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
export type QuestionCreatedPayload = {
readonly number: number,
readonly title: string,
readonly inboxId: string | null,
};
export type QuestionListFilter = 'all' | 'open';
export type QuestionListItemData = {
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
export type QuestionOrigin = {
readonly runSubject: string | null,
};
export type QuestionReaderData = {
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
export type QuestionResource = {
readonly id: string,
readonly actorId: string,
readonly inboxId: string | null,
readonly number: number,
readonly title: string,
readonly context: string,
readonly answer: string | null,
readonly status: QuestionStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly inbox: InboxResource | null,
};
export type QuestionShowPage = {
reader?: RecordReaderData,
question?: QuestionAnswerData,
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
export type QuestionStatus = 'open' | 'answered' | 'withdrawn';
export type QuestionsChatPage = {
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
export type QuestionsIndexPage = {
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
export type QuestionsPageLayout = {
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
export type UpdateQuestionData = {
readonly title?: string,
readonly context?: string,
readonly status?: QuestionStatus,
};
