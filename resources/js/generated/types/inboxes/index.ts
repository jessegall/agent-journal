import { RecordReaderData, ReaderSectionData, ScrolledLinesData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateInboxData = {
readonly label: string,
};
export type CreateMessageData = {
readonly body: string,
readonly answersMessageId: string | null,
readonly uploadIds: string[],
};
export type CreateUploadData = {
readonly file: undefined,
};
export type InboxMemberResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
};
export type InboxResource = {
readonly id: string,
readonly label: string,
};
export type InboxShowPage = {
reader?: RecordReaderData,
members?: ReaderSectionData,
messages?: ScrolledLinesData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type InboxesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type InboxesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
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
readonly answersMessageId: string | null,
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
