import { Icon, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type ChatActivityData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
};
export type ChatEntryData = {
readonly id: string,
readonly type: ChatEntryType,
readonly actorId: string,
readonly text: string,
readonly at: string,
};
export type ChatEntryType = 'message' | 'mark';
export type ChatLayoutData = {
readonly title: string,
readonly tabs: ChatTabData[],
readonly currentKey: string,
readonly tabsLabel: string,
readonly listLabel: string,
readonly listHref: string,
readonly emptyText: string,
readonly composerPlaceholder: string,
readonly sendLabel: string,
readonly panels: ChatPanelData[],
readonly closePanelLabel: string,
readonly widthLabel: string,
};
export type ChatMarkResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly type: ChatMarkType,
readonly subject: string,
};
export type ChatMarkType = 'working' | 'using' | 'done' | 'failed';
export type ChatPageLayout = {
layout?: ChatLayoutData,
};
export type ChatPanelData = {
readonly prop: string,
readonly label: string,
readonly icon: Icon,
readonly emptyText: string,
};
export type ChatShowPage = {
entries: ChatEntryData[],
activity: ChatActivityData[],
subagents: ChatActivityData[],
layout?: ChatLayoutData,
};
export type ChatTabData = {
readonly key: string,
readonly label: string,
readonly href: string,
readonly count: number | null,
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
