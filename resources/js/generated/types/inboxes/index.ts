import { PageActionData, CreationFormData, Icon, UsageData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, ScrollListData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, DriverRunResource, DriverRunHookCallResource } from '../core';
export type CreateInboxData = {
readonly label: string,
};
export type CreateMessageData = {
readonly body: string,
readonly files: undefined[],
};
export type CreateMessageInput = {
readonly inboxId: string,
readonly body: string,
};
export type CreateMessageRequestedPayload = {
readonly inboxId: string,
readonly body: string,
};
export type CreateUploadData = {
readonly file: undefined,
};
export type FileFilter = 'all' | 'images' | 'documents' | 'code' | 'other';
export type InboxActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type InboxListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
};
export type InboxMemberResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly createdAt: string,
readonly isHidden: boolean,
readonly openedAt: string,
readonly tabPosition: number,
readonly root: InboxResource | null,
};
export type InboxReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: string | null,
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
export type InboxResource = {
readonly id: string,
readonly label: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly unreadCount: number | null,
readonly tabPosition: number | null,
readonly members: InboxMemberResource[],
readonly messages: MessageResource[],
readonly newestMessages: MessageResource[],
readonly reactions: MessageReactionResource[],
readonly uploads: UploadResource[],
};
export type InboxShowPage = {
reader?: RecordReaderData,
members?: ReaderSectionData,
messages?: ScrollListData,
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
hasTopBar: boolean,
};
export type InboxesIndexPage = {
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
hasTopBar: boolean,
};
export type InboxesPageLayout = {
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
hasTopBar: boolean,
};
export type MessageCreatedPayload = {
readonly inboxId: string,
readonly messageId: string,
readonly number: number,
readonly authorId: string,
readonly body: string,
};
export type MessageListFilter = 'all' | 'replies';
export type MessageReactionData = {
readonly reaction: Reaction,
};
export type MessageReactionResource = {
readonly id: string,
readonly messageId: string,
readonly actorId: string,
readonly reaction: Reaction,
readonly createdAt: string,
readonly root: MessageResource | null,
};
export type MessageReadPayload = {
readonly inboxId: string,
readonly messageId: string,
readonly number: number,
readonly readerId: string,
};
export type MessageReaderResource = {
readonly id: string,
readonly messageId: string,
readonly actorId: string,
readonly createdAt: string,
readonly root: MessageResource | null,
};
export type MessageReceiptResource = {
readonly id: string,
readonly messageId: string,
readonly actorId: string,
readonly lastRunId: string | null,
readonly lastTurnId: string | null,
readonly answerId: string | null,
readonly firstReadAt: string,
readonly answeredAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly answer: MessageResource | null,
readonly lastRun: DriverRunResource | null,
readonly root: MessageResource | null,
};
export type MessageResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly repliesToMessageId: string | null,
readonly turnId: string | null,
readonly closingHookId: string | null,
readonly number: number,
readonly body: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly closingHook: DriverRunHookCallResource | null,
readonly reactions: MessageReactionResource[],
readonly readers: MessageReaderResource[],
readonly receipts: MessageReceiptResource[],
readonly repliesToMessage: MessageResource | null,
readonly root: InboxResource | null,
readonly uploads: UploadResource[],
};
export type MessageWindow = {
readonly repliedMessages: MessageResource[],
readonly unreadIds: string[],
readonly repliedIds: string[],
readonly uploads: UploadResource[],
readonly reactions: MessageReactionResource[],
};
export type Reaction = '👍' | '❤️' | '😂' | '🎉' | '👀' | '✅';
export type ReadMessageInput = {
readonly messageId: string,
};
export type TaggedReplyParts = {
readonly lead: string,
readonly replies: TaggedReplyWords[],
};
export type TaggedReplyWords = {
readonly inboxId: string,
readonly messageNumber: number,
readonly body: string,
readonly written: string,
};
export type TurnPresentation = {
readonly origin: undefined,
readonly turnId: string,
};
export type TurnReply = {
readonly origin: undefined,
readonly turnId: string,
readonly closingHook: undefined | null,
readonly answersOnly: boolean,
};
export type UpdateInboxData = {
readonly label: string,
};
export type UpdateInboxMemberData = {
readonly isHidden: boolean,
};
export type UpdateMessageData = {
readonly body: string,
};
export type UploadFolder = {
readonly name: string,
readonly path: string,
};
export type UploadResource = {
readonly id: string,
readonly inboxId: string,
readonly messageId: string | null,
readonly actorId: string,
readonly name: string,
readonly mimeType: string,
readonly size: number,
readonly storedPath: string,
readonly createdAt: string,
readonly message: MessageResource | null,
readonly root: InboxResource | null,
readonly isShared: boolean,
readonly isStored: boolean,
};
export type WaitingMessage = {
readonly inboxId: string,
readonly messageId: string,
readonly writerId: string,
readonly number: number,
};
