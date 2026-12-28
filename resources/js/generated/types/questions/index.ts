import { RecordReaderData, ChildCardData, ChildCardBadgeData, PagePanelData, BreadcrumbData, PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, PageLinkData, ListItemGroupData, PanelItemSettingData, PanelItemMarkData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData, BadgeData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, PanelListData } from '../core';
import { WordsOfferData, MessageExtensionData, ChatSwitcherData, ChatPinData, ChatLayoutData, ChatPanelData, ChatAgentBarData, ChatAgentTurnData, AgentStartsData, ChatEntryListData, ChatEntryChangesData, MissedReplyData, AgentMessageStateData, StartedAgentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatAgentUsageData, ChatConnectionData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
export type AnswerQuestionData = {
readonly answer: string,
};
export type ChatQuestionPage = {
question: QuestionAnswerData,
record: RecordReaderData,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
conversation: ChatConversationData,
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
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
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
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
};
export type QuestionOrigin = {
readonly runSubject: string | null,
readonly shownInboxId: string | null,
};
export type QuestionPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly settings: PanelItemSettingData[],
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
readonly version: string | null,
readonly hasEnded: boolean,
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
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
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
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly titleExtensions?: ReaderTitleExtensionData[],
readonly image: string | null,
};
export type QuestionResource = {
readonly id: string,
readonly actorId: string,
readonly inboxId: string | null,
readonly shownInboxId: string | null,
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
reader: RecordReaderData,
question: QuestionAnswerData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type QuestionStatus = 'open' | 'answered' | 'withdrawn';
export type QuestionsChatPage = {
items: PanelListData,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type QuestionsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type QuestionsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type UpdateQuestionData = {
readonly title?: string,
readonly context?: string,
readonly status?: QuestionStatus,
};
export const answerQuestionLimits = {
    "answer": 20000
}
export const createQuestionLimits = {
    "title": 60,
    "choices": 20
}
export const questionChoiceLimits = {
    "label": 200,
    "note": 500
}
export const updateQuestionLimits = {
    "title": 60
}
