import { RecordReaderData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ChildCardData, ChildCardBadgeData, PageActionData, PagePanelData, BreadcrumbData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, DriverMarkData, ListFactsData, ListItemGroupData, PanelItemMarkData, PanelItemFocusData, MenuData, ReaderFieldData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, BadgeData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, PanelListData } from '../core';
import { WordsOfferData, MessageExtensionData, ChatSwitcherData, ChatMessageSearchData, ChatPinData, ChatLayoutData, ChatPanelData, ChatAgentBarData, ChatAgentTurnData, AgentStartsData, ChatEntryListData, ChatEntryChangesData, MissedReplyData, StartedAgentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, DockItemData, ChatAgentMenuData, ChatAgentUsageData, ChatConnectionData, ChatComposerTopData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
export type AnswerQuestionData = {
readonly answer?: string,
readonly verdict?: QuestionVerdict,
readonly version?: number,
};
export type AnsweredQuestionFacts = {
readonly actorId: string,
};
export type AnswererType = 'user' | 'agent';
export type ChatQuestionPage = {
question: QuestionAnswerData,
record: RecordReaderData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CreateQuestionData = {
readonly title: string,
readonly context: string,
readonly choices: QuestionChoiceData[],
readonly takesSeveral: boolean,
readonly answerer: QuestionAnswerer,
readonly shows: QuestionShowData[],
};
export type EarlierVersionCardData = {
readonly number: number,
readonly label: string,
readonly shows: ShownCardData[],
readonly reason: string | null,
readonly deniedBy: string | null,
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
readonly answeredBy: string | null,
readonly answererName: string | null,
readonly answerUrl: string,
readonly isOpen: boolean,
readonly choices: QuestionChoiceData[],
readonly takesSeveral: boolean,
readonly shows: ShownCardData[],
readonly isJudged: boolean,
readonly version: number,
readonly versionLabel: string,
readonly earlier: EarlierVersionCardData[],
};
export type QuestionAnsweredConditionData = {
readonly key: string,
};
export type QuestionAnswerer = 'anyone' | 'user';
export type QuestionCardData = {
readonly question: QuestionAnswerData,
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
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
readonly author?: string | null,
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
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type QuestionOrigin = {
readonly runSubject: string | null,
readonly shownInboxId: string | null,
readonly parentActorId: string | null,
};
export type QuestionPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
readonly version: string | null,
readonly hasEnded: boolean,
readonly noteTime: string | null,
readonly focus: PanelItemFocusData | null,
readonly lineHref: string | null,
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
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type QuestionReaderData = {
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
readonly answerer: QuestionAnswerer,
readonly answeredAt: string | null,
readonly answeredByType: AnswererType | null,
readonly version: number,
readonly verdict: QuestionVerdict | null,
readonly reason: string | null,
};
export type QuestionShowData = {
readonly record: string,
readonly name: string,
};
export type QuestionShowPage = {
reader: RecordReaderData,
title: string,
question: QuestionAnswerData,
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
export type QuestionStatus = 'open' | 'answered' | 'withdrawn';
export type QuestionVerdict = 'accepted' | 'denied';
export type QuestionVersionData = {
readonly number: number,
readonly shows: ShownThingData[],
readonly verdict: QuestionVerdict | null,
readonly reason: string | null,
readonly answeredByActorId: string | null,
};
export type QuestionsChatPage = {
items: PanelListData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type QuestionsIndexPage = {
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
export type QuestionsPageLayout = {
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
export type ShownCardData = {
readonly name: string,
readonly type: ShownType,
readonly href: string | null,
readonly width: number | null,
readonly height: number | null,
};
export type ShownQuestionAnsweredConditionData = {
readonly subject: string | null,
readonly key: string,
};
export type ShownThingData = {
readonly record: string,
readonly name: string,
readonly type: ShownType,
readonly width: number | null,
readonly height: number | null,
readonly revision: number | null,
};
export type ShownType = 'picture' | 'file' | 'document' | 'artifact';
export type UpdateQuestionData = {
readonly title?: string,
readonly context?: string,
readonly status?: QuestionStatus,
readonly reason?: string,
readonly shows: QuestionShowData[],
};
export const answerQuestionLimits = {
    "answer": 20000
}
export const createQuestionLimits = {
    "title": 60,
    "choices": 20,
    "shows": 8
}
export const questionAnsweredConditionLimits = {
    "key": 80
}
export const questionChoiceLimits = {
    "label": 200,
    "note": 500
}
export const questionShowLimits = {
    "name": 60
}
export const shownQuestionAnsweredConditionLimits = {
    "subject": 100,
    "key": 80
}
export const updateQuestionLimits = {
    "title": 60,
    "reason": 240,
    "shows": 8
}
