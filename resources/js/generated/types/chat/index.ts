import { Icon, DriverMarkData, DriverRunFileChangeResource, PageComponentData, PageNoticeData, ListResultsData, ListFrameData, ListFiltersData, PageActionData, DialogDraftData, CreationOptionData, RecordReaderData } from '../core';
import { ScriptVocabularyData, ScriptResource, ScriptCompilationData, ScriptPanelSetData } from '../scripts';
export type ChatActivityData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly input: string,
readonly output: string | null,
};
export type ChatActivityPage = {
items: ChatActivityData[],
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatAgentActivityData = {
readonly key: string,
readonly actorId: string,
readonly program: string,
readonly arguments: string | null,
};
export type ChatAgentBarData = {
readonly isWorking: boolean,
readonly restingLabel: string,
readonly agent: ChatAgentData | null,
readonly menuLabel: string,
readonly openAgentLabel: string,
readonly activityLabel: string,
readonly terminalLabel: string,
readonly workingLabel: string,
readonly thinkingLabel: string,
readonly stop: ChatStopData | null,
readonly waitingLabel: string,
readonly waitingFor: string | null,
readonly stoppingLabel: string,
readonly isOffline: boolean,
};
export type ChatAgentData = {
readonly actorId: string,
readonly name: string,
readonly mark: DriverMarkData,
readonly line: string,
readonly href: string,
readonly settings: ChatAgentSettingData[],
};
export type ChatAgentSettingData = {
readonly title: string,
readonly choices: ChatChoiceData[],
};
export type ChatAttachmentData = {
readonly id: string,
readonly name: string,
readonly size: string,
readonly href: string,
};
export type ChatAuthorData = {
readonly name: string,
readonly initials: string,
readonly mark: DriverMarkData | null,
};
export type ChatChoiceData = {
readonly label: string,
readonly url: string,
readonly isCurrent: boolean,
};
export type ChatConversationData = {
readonly key: string,
readonly title: string,
readonly firstUnreadKey: string | null,
readonly panels: ChatPanelData[],
readonly reactions: string[],
readonly emptyText: string,
readonly composerPlaceholder: string,
readonly sendLabel: string,
readonly markWhenLabel: string,
readonly markSegmentsLabel: string,
};
export type ChatEntryData = {
readonly id: string,
readonly type: ChatEntryType,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly isByViewer: boolean,
readonly text: string,
readonly html: string,
readonly at: string,
readonly icon: Icon | null,
readonly details: ChatMarkDetailData[],
readonly replyTo: ChatReplyData | null,
readonly isRead: boolean,
readonly attachments: ChatAttachmentData[],
readonly question: ChatQuestionData | null,
readonly reactions: ChatReactionData[],
readonly segments: ChatShellSegmentData[],
};
export type ChatEntryType = 'message' | 'mark' | 'question';
export type ChatFileEditData = {
readonly key: string,
readonly change: DriverRunFileChangeResource,
};
export type ChatFileEditsPage = {
items: ChatFileEditData[],
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatLayoutData = {
readonly title: string,
readonly tabs: ChatTabData[],
readonly currentKey: string,
readonly tabsLabel: string,
readonly listLabel: string,
readonly listHref: string,
readonly panels: ChatPanelData[],
readonly openPanelKey: string | null,
readonly closePanelHref: string,
readonly closePanelLabel: string,
readonly inspectorLabel: string,
readonly inputLabel: string,
readonly outputLabel: string,
readonly noOutputText: string,
readonly widthLabel: string,
readonly newChatLabel: string,
readonly newChatHref: string,
};
export type ChatListItemData = {
readonly count: number | null,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly hasActions: boolean,
};
export type ChatMarkDetailData = {
readonly label: string,
readonly value: string,
};
export type ChatMarkResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly type: ChatMarkType,
readonly subject: string,
};
export type ChatMarkType = 'working' | 'using' | 'done' | 'failed' | 'activity' | 'stopped' | 'question';
export type ChatNewPage = {
title: string,
form?: NewChatFormData,
};
export type ChatPageLayout = {
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatPanelData = {
readonly key: string,
readonly label: string,
readonly href: string,
readonly component: PageComponentData,
readonly emptyNotice: PageNoticeData,
};
export type ChatPanelPageLayout = {
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatQuestionData = {
readonly number: number,
readonly title: string,
readonly context: string,
readonly answer: string | null,
readonly isOpen: boolean,
readonly answerUrl: string,
};
export type ChatReactionData = {
readonly reaction: string,
readonly count: number,
readonly isViewers: boolean,
};
export type ChatReplyData = {
readonly id: string,
readonly authorName: string,
readonly text: string,
};
export type ChatShellSegmentData = {
readonly text: string,
readonly isRunning: boolean,
readonly milliseconds: number | null,
readonly exitCode: number | null,
};
export type ChatShowPage = {
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatStopData = {
readonly url: string,
readonly label: string,
readonly isRequested: boolean,
};
export type ChatSubagentsPage = {
items: ChatActivityData[],
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatTabData = {
readonly key: string,
readonly label: string,
readonly href: string,
readonly closeUrl: string,
readonly count: number | null,
readonly mark: DriverMarkData | null,
readonly isWorking: boolean,
};
export type ChatTerminalLineData = {
readonly key: string,
readonly prompt: ChatTerminalPrompt,
readonly text: string,
readonly output: string | null,
readonly refusal: string | null,
};
export type ChatTerminalPage = {
items: ChatTerminalLineData[],
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
};
export type ChatTerminalPrompt = '$' | '#' | '>';
export type ChatsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ChatsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ChosenAccount = {
readonly accountId: string,
readonly model: string,
readonly effort: string,
};
export type CreateChatData = {
readonly label: string,
readonly model: string,
readonly effort: string,
};
export type CreateChatMarkData = {
readonly type: ChatMarkType,
readonly subject: string,
readonly icon?: Icon,
readonly details?: Record<string, string>,
};
export type CreateChatMessageData = {
readonly body: string,
readonly files: undefined[],
};
export type FileListItemData = {
readonly shareHref: string | null,
readonly shareLabel: string,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly hasActions: boolean,
};
export type FilesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type FilesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type NewChatAccountData = {
readonly id: string,
readonly label: string,
readonly mark: DriverMarkData,
readonly models: string[],
readonly efforts: string[],
};
export type NewChatFormData = {
readonly title: string,
readonly nameLabel: string,
readonly namePlaceholder: string,
readonly profileLabel: string,
readonly noProfileLabel: string,
readonly profiles: NewChatProfileData[],
readonly defaultProfile: string | null,
readonly projectLabel: string,
readonly noProjectLabel: string,
readonly projects: CreationOptionData[],
readonly agentLabel: string,
readonly accounts: NewChatAccountData[],
readonly modelLabel: string,
readonly effortLabel: string,
readonly noAccountText: string,
readonly addAccountLabel: string,
readonly addAccountHref: string,
readonly startLabel: string,
readonly url: string,
};
export type NewChatProfileData = {
readonly value: string,
readonly label: string,
readonly program: string,
readonly model: string,
};
export type ScriptChatPage = {
entries: ChatEntryData[],
agentActivity: ChatAgentActivityData[],
agentBar?: ChatAgentBarData,
conversation?: ChatConversationData,
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
revisionNumber?: number,
panels?: ScriptPanelSetData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ScriptChatStartData = {
readonly notice: PageNoticeData,
readonly placeholder: string,
readonly sendLabel: string,
readonly url: string,
readonly hasAccount: boolean,
readonly addAccountLabel: string,
readonly addAccountHref: string,
};
export type ScriptChatStartPage = {
start?: ScriptChatStartData,
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
revisionNumber?: number,
panels?: ScriptPanelSetData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type SearchToolHit = {
readonly record: string,
readonly title: string,
};
export type UpdateChatMarkData = {
readonly label: string,
readonly value: string,
};
