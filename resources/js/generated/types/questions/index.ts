import { RecordReaderData, BreadcrumbData, PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, ListItemGroupData, ReaderSettingData, BadgeData, MenuData, ReaderFieldData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, PanelItemData } from '../core';
import { ChatSwitcherData, ChatPinData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, AgentMessageStateData, SubagentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
import { AgentStartsData } from '../agents';
export type AnswerQuestionData = {
readonly answer: string,
};
export type ChatQuestionPage = {
question?: QuestionAnswerData,
record?: RecordReaderData,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
agentStarts?: AgentStartsData | null,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CreateQuestionData = {
readonly title: string,
readonly context: string,
readonly choices: QuestionChoiceData[],
readonly takesSeveral: boolean,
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
readonly choices: QuestionChoiceData[],
readonly takesSeveral: boolean,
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
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
};
export type QuestionChoiceData = {
readonly label: string,
readonly note: string | null,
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
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
};
export type QuestionOrigin = {
readonly runSubject: string | null,
};
export type QuestionPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly settings: ReaderSettingData[],
readonly number: number | null,
readonly badge: BadgeData | null,
readonly facts: string | null,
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
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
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
readonly takesSeveral: boolean,
};
export type QuestionShowPage = {
reader?: RecordReaderData,
question?: QuestionAnswerData,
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
export type QuestionStatus = 'open' | 'answered' | 'withdrawn';
export type QuestionsChatPage = {
items: PanelItemData[],
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
agentStarts?: AgentStartsData | null,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type QuestionsIndexPage = {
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
export type QuestionsPageLayout = {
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
export type UpdateQuestionData = {
readonly title?: string,
readonly context?: string,
readonly status?: QuestionStatus,
};
