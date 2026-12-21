import { PanelItemData, BreadcrumbData, RecordReaderData, PageActionData, CreationFormData, Icon, ReaderStateData, PageComponentData, MenuReferenceData, IconStatus, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListItemGroupData, ReaderSettingData, BadgeData, MenuData, ReaderFieldData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData } from '../core';
import { ChatSwitcherData, ChatPinData, ChatLayoutData, ChatAgentBarData, ChatEntryListData, AgentMessageStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, ChatAgentMenuData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
import { AgentStartsData } from '../agents';
export type ChatMemoriesPage = {
items: PanelItemData[],
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
agentStarts?: AgentStartsData | null,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatMemoryPage = {
record?: RecordReaderData,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout?: ChatLayoutData,
agentBar?: ChatAgentBarData,
agentStarts?: AgentStartsData | null,
entries?: ChatEntryListData,
newestEntries?: ChatEntryListData | null,
agentMessageStates: AgentMessageStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock?: ChatDockData,
agentMenu?: ChatAgentMenuData | null,
conversation?: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CreateMemoryData = {
readonly text: string,
readonly weight: number,
};
export type FadedMemoriesMarkData = {
readonly removed: FadedMemoryData[],
readonly faded: FadedMemoryData[],
};
export type FadedMemoryData = {
readonly number: number,
readonly text: string,
readonly line: string,
readonly href: string,
};
export type MemoryActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type MemoryCardData = {
readonly text: string,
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
};
export type MemoryIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MemoryListFilter = 'active' | 'faded' | 'all';
export type MemoryListItemData = {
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
};
export type MemoryPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MemoryPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly settings: ReaderSettingData[],
readonly number: number | null,
readonly badge: BadgeData | null,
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
};
export type MemoryReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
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
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
};
export type MemoryResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly weight: number,
readonly status: MemoryStatus,
readonly createdAt: string,
readonly updatedAt: string,
};
export type MemoryShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MemoryStatus = 'active' | 'faded';
export type UpdateMemoryData = {
readonly text?: string,
readonly weight?: number,
readonly status?: MemoryStatus,
};
export type WeighMemoriesData = {
readonly weights: Record<string, number>,
};
