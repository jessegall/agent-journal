import { PageActionData, CreationFormData, Icon, ReaderStateData, ReaderFieldData, ReaderSectionData, RecordReaderData, ScrollListData, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type CreateInboxData = {
readonly label: string,
};
export type CreateMessageData = {
readonly body: string,
};
export type CreateUploadData = {
readonly file: undefined,
};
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
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly hasActions: boolean,
readonly actions: PageActionData[],
};
export type InboxMemberResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
};
export type InboxReaderData = {
readonly title: string,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly primaryActions: PageActionData[],
readonly secondaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly sections: ReaderSectionData[],
};
export type InboxResource = {
readonly id: string,
readonly label: string,
};
export type InboxShowPage = {
reader?: RecordReaderData,
members?: ReaderSectionData,
messages?: ScrollListData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type InboxesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type InboxesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type MessageReactionData = {
readonly reaction: Reaction,
};
export type MessageReactionResource = {
readonly id: string,
readonly messageId: string,
readonly actorId: string,
readonly reaction: Reaction,
};
export type MessageReaderResource = {
readonly id: string,
readonly messageId: string,
readonly actorId: string,
};
export type MessageResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly number: number,
readonly body: string,
readonly repliesToMessageId: string | null,
};
export type Reaction = '👍' | '❤️' | '😂' | '🎉' | '👀' | '✅';
export type UpdateInboxData = {
readonly label: string,
};
export type UpdateInboxMemberData = {
readonly isHidden: boolean,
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
};
