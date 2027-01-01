import { PageActionData, CreationFormData, Icon, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, RecordReaderData, ScrollListData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, ChainData } from '../core';
export type ArchiveFilter = 'active' | 'archived';
export type AwaitedReaderResource = {
readonly id: string,
readonly messageId: string,
readonly inboxId: string,
readonly actorId: string,
readonly createdAt: string,
readonly root: MessageResource | null,
};
export type CreateInboxData = {
readonly label: string,
};
export type CreateMessageData = {
readonly body: string,
readonly files: undefined[],
readonly requestsAnswer: boolean,
};
export type CreateUploadData = {
readonly file: undefined,
};
export type FileFilter = 'all' | 'images' | 'documents' | 'code' | 'other';
export type InboxAccess = 'full' | 'read';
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
export type InboxListing = 'listed' | 'unlisted';
export type InboxListingData = {
readonly extensionDomain: string,
readonly listing: InboxListing,
};
export type InboxMemberResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly createdAt: string,
readonly isHidden: boolean,
readonly openedAt: string,
readonly access: InboxAccess,
readonly root: InboxResource | null,
};
export type InboxMemberRow = {
readonly id: string,
readonly inbox_id: string,
readonly actor_id: string,
readonly created_at: string,
readonly is_hidden: boolean,
readonly opened_at: string,
readonly access: string,
};
export type InboxReaderData = {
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
export type InboxResource = {
readonly id: string,
readonly ownerActorId: string | null,
readonly label: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isArchived: boolean,
readonly labelRevision: number,
readonly namingUntil: undefined | null,
readonly madeByExtension: string | null,
readonly isUnlisted: boolean,
readonly unreadCount: number | null,
readonly awaitedReaders: AwaitedReaderResource[] | null,
readonly members: InboxMemberResource[] | null,
readonly messages: MessageResource[] | null,
readonly newestMessages: MessageResource[] | null,
readonly reactions: MessageReactionResource[] | null,
readonly uploads: UploadResource[] | null,
readonly lastWrittenAt: undefined | null,
};
export type InboxShowPage = {
reader: RecordReaderData,
members: ReaderSectionData,
messages: ScrollListData,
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
export type InboxesIndexPage = {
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
export type InboxesPageLayout = {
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
export type MessageCopy = {
readonly key: string | null,
readonly revision: number,
readonly writtenAt: undefined | null,
readonly requestsAnswer: boolean,
readonly isGrowing: boolean,
readonly bulkId: string | null,
readonly writtenForActorId: string | null,
readonly isNarration: boolean,
readonly workSubjects: string[],
readonly isFromPage: boolean,
readonly seenIds: string[],
readonly turnIds: string[],
};
export type MessageHeaderData = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly number: number,
readonly createdAt: string,
readonly version: number,
readonly isFromPage: boolean,
readonly requestsAnswer: boolean,
};
export type MessageListFilter = 'all' | 'replies' | 'narration';
export type MessageOrigin = {
readonly workSubjects: string[],
readonly chain: ChainData | null,
readonly revision: number,
readonly sendKey: string | null,
readonly writtenAt: undefined | null,
readonly bulkId: string | null,
readonly guarding: undefined,
readonly writtenForActorId: string | null,
readonly number: number | null,
readonly isNarration: boolean,
readonly isFromPage: boolean,
readonly seenIds: string[],
readonly turnIds: string[],
};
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
readonly replyId: string | null,
readonly firstReadAt: string,
readonly settledAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly reply: MessageResource | null,
readonly root: MessageResource | null,
};
export type MessageResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly repliesToMessageId: string | null,
readonly writtenForActorId: string | null,
readonly number: number,
readonly body: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly version: number,
readonly requestsAnswer: boolean,
readonly isImportant: boolean,
readonly isNarration: boolean,
readonly repliesByOthersCount: number | null,
readonly awaitedReaders: AwaitedReaderResource[] | null,
readonly reactions: MessageReactionResource[] | null,
readonly readers: MessageReaderResource[] | null,
readonly receipts: MessageReceiptResource[] | null,
readonly replies: MessageResource[] | null,
readonly repliesToMessage?: MessageResource | null,
readonly root: InboxResource | null,
readonly uploads: UploadResource[] | null,
readonly awaitedReadersCount: number | null,
};
export type Reaction = '👍' | '❤️' | '😂' | '🎉' | '👀' | '✅';
export type RenameInboxData = {
readonly label: string,
};
export type TagRefusal = 'may_not_write' | 'no_such_message';
export type TaggedPiece = {
readonly text: string,
readonly isEnded: boolean,
readonly isImportant: boolean,
};
export type TaggedReplyBody = {
readonly inboxId: string,
readonly messageId: string | null,
readonly body: string,
};
export type TaggedReplyText = {
readonly lead: string,
readonly replies: TaggedReplyBody[],
readonly after: string | null,
};
export type TaggedTarget = {
readonly inbox: undefined,
readonly message: undefined | null,
};
export type UpdateMessageData = {
readonly body: string,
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
};
export const createInboxLimits = {
    "label": 120
}
export const createMessageLimits = {
    "body": 20000
}
export const renameInboxLimits = {
    "label": 120
}
export const updateMessageLimits = {
    "body": 20000
}
