import { Icon, DriverMarkData, ChildScreenTabData, MenuItemData, RecordCardData, TextBlockData, DriverRunFileChangeResource, PagePanelData, PageActionData, PageNoticeData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, ReaderStateData, RecordCardStatus, PageComponentData, FolderMode, CreationFormData, RecordReaderData, FilePreviewData, CreationOptionData } from '../core';
import { ScriptVocabularyData, ScriptResource, ScriptCompilationData } from '../scripts';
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
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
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
readonly contextMenu: string,
};
export type ChatAgentSettingData = {
readonly title: string,
readonly choices: ChatChoiceData[],
};
export type ChatAttachmentData = {
contextMenu: string | null,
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
readonly panels: ChildScreenTabData[],
readonly reactions: string[],
readonly messageControls: MenuItemData[],
readonly emptyText: string,
readonly composerPlaceholder: string,
readonly sendLabel: string,
readonly markWhenLabel: string,
readonly markSegmentsLabel: string,
};
export type ChatDockData = {
readonly items: DockItemData[],
readonly label: string,
readonly foldLabel: string,
readonly unfoldLabel: string,
readonly openLabel: string,
};
export type ChatEntryData = {
contextMenu: string | null,
readonly id: string,
readonly position: string,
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
readonly delivery: MessageDeliveryData,
readonly attachments: ChatAttachmentData[],
readonly card: RecordCardData | null,
readonly reactions: ChatReactionData[],
readonly segments: ChatShellSegmentData[],
readonly textBlocks: TextBlockData[],
};
export type ChatEntryDirection = 'older' | 'newer' | 'around';
export type ChatEntryListData = {
readonly chatKey: string,
readonly items: ChatEntryData[],
readonly previousPosition: string | null,
readonly isAtEnd: boolean,
};
export type ChatEntryPage = {
readonly records: (undefined | undefined)[],
readonly previous: undefined | null,
readonly hasNewer: boolean,
};
export type ChatEntryType = 'message' | 'mark' | 'card';
export type ChatFileEditData = {
readonly key: string,
readonly change: DriverRunFileChangeResource,
readonly isLong: boolean,
readonly shownLines: number,
readonly showAllLabel: string,
readonly showFewerLabel: string,
readonly contextMenu: string | null,
};
export type ChatFileEditsPage = {
items: ChatFileEditData[],
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
};
export type ChatLayoutData = {
readonly title: string,
readonly tabs: ChatTabData[],
readonly currentKey: string,
readonly tabsLabel: string,
readonly listLabel: string,
readonly listHref: string,
readonly panel: PagePanelData,
readonly openPanel: ChatPanelData | null,
readonly inputLabel: string,
readonly outputLabel: string,
readonly noOutputText: string,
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
readonly contextMenu: string | null,
readonly actions: PageActionData[],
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
export type ChatMarkType = 'working' | 'using' | 'done' | 'failed' | 'activity' | 'stopped' | 'refused' | 'record';
export type ChatNewPage = {
title: string,
form?: NewChatFormData,
};
export type ChatPageInput = {
readonly inboxId: string,
};
export type ChatPageLayout = {
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
};
export type ChatPanelData = {
readonly key: string,
readonly emptyNotice: PageNoticeData,
};
export type ChatPanelPageLayout = {
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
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
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
};
export type ChatStopData = {
readonly url: string,
readonly label: string,
readonly isRequested: boolean,
};
export type ChatSubagentsPage = {
items: ChatActivityData[],
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
};
export type ChatTabData = {
readonly key: string,
readonly label: string,
readonly href: string,
readonly closeUrl: string,
readonly moveUrl: string,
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
readonly contextMenu: string | null,
};
export type ChatTerminalPage = {
items: ChatTerminalLineData[],
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
};
export type ChatTerminalPrompt = '$' | '#' | '>';
export type ChatsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
};
export type ChatsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
};
export type ChosenAccount = {
readonly accountId: string,
readonly model: string,
readonly effort: string,
};
export type CloseDockItemsData = {
readonly versions: Record<string, number>,
};
export type CommandCardData = {
readonly output: string,
readonly emptyText: string,
readonly isRunning: boolean,
readonly stop: PageActionData | null,
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: string | null,
};
export type CreateChatData = {
readonly label: string,
readonly model: string,
readonly effort: string,
readonly folderMode: FolderMode,
};
export type CreateChatMarkData = {
readonly type: ChatMarkType,
readonly subject: string,
readonly icon?: Icon,
readonly details?: Record<string, string>,
};
export type CreateDockItemData = {
readonly record: string,
readonly isWaiting: boolean,
};
export type DockItemActionPair = {
readonly pin: PageActionData,
readonly close: PageActionData,
};
export type DockItemCloser = 'user' | 'agent';
export type DockItemData = {
readonly key: string,
readonly card: RecordCardData,
readonly isPinned: boolean,
readonly pin: PageActionData,
readonly close: PageActionData,
readonly fromLabel: string,
};
export type DockItemResource = {
readonly id: string,
readonly inboxId: string,
readonly record: string,
readonly isPinned: boolean,
readonly isWaiting: boolean,
readonly version: number,
readonly inboxLabel: string,
};
export type DockItemVersionData = {
readonly version: number,
};
export type DockRestriction = {
readonly isLimitedToMarks: boolean,
readonly markInboxIds: string[],
};
export type FileActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type FileShowPage = {
reader?: RecordReaderData,
preview?: FilePreviewData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
};
export type FilesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
};
export type FilesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
};
export type FloatingDockItemsPropsData = {
floatingDockItems: DockItemData[],
};
export type MessageDelivery = 'waiting' | 'delivered' | 'read' | 'replied';
export type MessageDeliveryData = {
readonly state: MessageDelivery,
readonly label: string,
readonly isRead: boolean,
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
readonly folderLabel: string,
readonly folderOptions: CreationOptionData[],
readonly busyProjects: string[],
readonly busyFolderNote: string,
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
readonly effort: string,
};
export type QuestionCreatedPayload = {
readonly number: number,
readonly title: string,
readonly inboxId: string,
};
export type QuoteMessageMenuActionData = {
readonly messageId: string,
type: string,
};
export type ReactToMessageMenuActionData = {
readonly messageId: string,
readonly reaction: string,
type: string,
};
export type RefuseChatMarkData = {
readonly reason: string,
};
export type ReplyToMessageMenuActionData = {
readonly messageId: string,
type: string,
};
export type ScriptChatPage = {
chatId: string,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentActivity: ChatAgentActivityData[],
agentBar?: ChatAgentBarData,
dock?: ChatDockData,
conversation?: ChatConversationData,
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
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
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
};
export type SetExpandedMenuActionData = {
readonly subject: string,
readonly isExpanded: boolean,
type: string,
};
export type UpdateChatMarkData = {
readonly label: string,
readonly value: string,
};
export type UpdateDockItemData = {
readonly version: number,
readonly isPinned: boolean,
};
export type WindowMenuActionData = {
readonly cardId: string,
readonly operation: WindowOperation,
type: string,
};
export type WindowOperation = 'fold' | 'expand' | 'undock' | 'dock-back' | 'move' | 'resize';
