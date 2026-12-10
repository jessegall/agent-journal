import { ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type ChatEntryData = {
readonly id: string,
readonly type: ChatEntryType,
readonly actorId: string,
readonly text: string,
readonly at: string,
};
export type ChatEntryType = 'message' | 'mark';
export type ChatMarkResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly type: ChatMarkType,
readonly subject: string,
};
export type ChatMarkType = 'working' | 'using' | 'done' | 'failed';
export type ChatShowPage = {
entries: ChatEntryData[],
composer: {
placeholder: string,
send: string,
},
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ChatsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ChatsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type CreateChatMarkData = {
readonly inboxId: string,
readonly type: ChatMarkType,
readonly subject: string,
};
