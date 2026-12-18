import { ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, PageActionData, DriverMarkData, AccountSignInData, Icon, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, AccountLoginResource, SetupStepLayoutData, SetupHeaderData, CreationFormData, UsageData, DeletionData, PagePanelData, AccountResource, DriverRunResource, AgentPublicationResource } from '../core';
import { ActorResource } from '../actors';
import { InboxResource, MessageResource, CreateMessageData } from '../inboxes';
export type AccountAgentsPage = {
addAccount?: AddAccountDialogData,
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
export type AccountProviderChoiceData = {
readonly value: string,
readonly mark: DriverMarkData,
readonly signIns: AccountSignInData[],
};
export type AccountReaderData = {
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
export type AccountShowPage = {
reader?: RecordReaderData,
accountLogins: AccountLoginResource[],
connectedAccounts: ConnectedAccountData[],
addAccount?: AddAccountDialogData,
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
export type AccountSignInPage = {
accountLogins: AccountLoginResource[],
openingText: string,
failedTitle: string,
hasTopBar: boolean,
};
export type AccountsIndexPage = {
accountLogins: AccountLoginResource[],
connectedAccounts: ConnectedAccountData[],
addAccount?: AddAccountDialogData,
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
export type AccountsPageLayout = {
accountLogins: AccountLoginResource[],
connectedAccounts: ConnectedAccountData[],
addAccount?: AddAccountDialogData,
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
export type AccountsSetupPage = {
skipLabel: string,
connectedState: string,
anotherLabel: string,
continueLabel: string,
accountLogins: AccountLoginResource[],
connectedAccounts: ConnectedAccountData[],
addAccount?: AddAccountDialogData,
connectedLayout?: SetupStepLayoutData,
accounts?: {
name: string,
program: string,
}[],
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
hasTopBar: boolean,
};
export type AddAccountDialogData = {
readonly dialog: string,
readonly title: string,
readonly providers: AccountProviderChoiceData[],
readonly providerLabel: string,
readonly methodLabel: string,
readonly chooseHint: string,
readonly continueLabel: string,
readonly backLabel: string,
readonly connectLabel: string,
readonly connectedTitle: string,
readonly nameLabel: string,
readonly doneLabel: string,
readonly url: string,
readonly loginUrl: string,
readonly startingText: string,
readonly openingText: string,
readonly signInStepTitle: string,
readonly signInStepLine: string,
readonly openLinkLabel: string,
readonly codeStepTitle: string,
readonly deviceCodeText: string,
readonly codeLabel: string,
readonly codeHint: string,
readonly sendCodeLabel: string,
readonly waitingText: string,
readonly connectingText: string,
readonly failedTitle: string,
readonly tryAgainLabel: string,
};
export type AgentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type AgentAssignmentResource = {
readonly id: string,
readonly parentId: string,
readonly parentActorId: string,
readonly childId: string,
readonly childActorId: string,
readonly inboxId: string,
readonly messageId: string,
readonly subject: string,
readonly requestDigest: string,
readonly inputDigest: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly child: AgentResource | null,
readonly childActor: ActorResource | null,
readonly inbox: InboxResource | null,
readonly message: MessageResource | null,
readonly parent: AgentResource | null,
readonly parentActor: ActorResource | null,
};
export type AgentListFilter = 'all' | 'journal' | 'terminal';
export type AgentListItemData = {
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
export type AgentPanelPageLayout = {
reader?: RecordReaderData,
deletion?: DeletionData,
panel?: PagePanelData,
addAccount?: AddAccountDialogData,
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
export type AgentReaderData = {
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
export type AgentResource = {
readonly id: string,
readonly actorId: string,
readonly accountId: string,
readonly parentId: string | null,
readonly number: number,
readonly name: string,
readonly driver: string,
readonly model: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly effort: string,
readonly subagentType: SubagentType | null,
readonly originSubject: string | null,
readonly nativeKey: string | null,
readonly account: AccountResource | null,
readonly children: AgentResource[],
readonly nativeOccurrence: NativeOccurrenceResource | null,
readonly openRuns: DriverRunResource[],
readonly parent: AgentResource | null,
readonly publication: AgentPublicationResource | null,
readonly isNative: boolean,
};
export type AgentShowPage = {
reader?: RecordReaderData,
deletion?: DeletionData,
panel?: PagePanelData,
addAccount?: AddAccountDialogData,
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
export type AgentShowPageLayout = {
reader?: RecordReaderData,
deletion?: DeletionData,
panel?: PagePanelData,
addAccount?: AddAccountDialogData,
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
export type AgentsIndexPage = {
addAccount?: AddAccountDialogData,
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
export type AgentsPageLayout = {
addAccount?: AddAccountDialogData,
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
export type AssignmentData = {
readonly receipt: AssignmentReceiptData,
readonly message: CreateMessageData,
};
export type AssignmentReceiptData = {
readonly subject: string,
readonly requestDigest: string,
readonly inputDigest: string,
};
export type ConnectedAccountData = {
readonly label: string,
readonly renameUrl: string,
};
export type CreateAgentData = {
readonly name?: string,
readonly driver: string,
readonly model: string,
readonly effort: string,
};
export type DeleteAgentData = {
readonly force: boolean,
};
export type DeliveryObservation = {
readonly causeKey: string,
readonly messageIds: string[],
readonly status: TurnDeliveryStatus,
readonly reason: string | null,
};
export type DeliveryVersionData = {
readonly version: number,
};
export type FamilyLink = {
readonly type: SubagentType,
readonly originSubject: string,
readonly nativeKey: string | null,
};
export type HoldAgentNoticeData = {
readonly source: string,
readonly text: string,
readonly inboxId: string | null,
};
export type InboxMessageNotice = {
readonly agentActorId: string,
readonly inboxId: string,
readonly messageId: string,
readonly messageText: string,
};
export type NativeOccurrenceResource = {
readonly id: string,
readonly hostActorId: string,
readonly driverRunId: string,
readonly childId: string | null,
readonly sessionDigest: string,
readonly occurrence: string,
readonly sequence: number,
readonly status: NativeStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly driverRun: DriverRunResource | null,
readonly hostActor: ActorResource | null,
readonly root: AgentResource | null,
};
export type NativeStatus = 'running' | 'finished' | 'interrupted';
export type OccurrenceChange = {
readonly occurrence: string,
readonly sequence: number,
readonly status: NativeStatus,
readonly sessionDigest: string,
};
export type PromptPayload = {
readonly event: string,
readonly prompt: string,
};
export type SessionPayload = {
readonly event: string,
};
export type StartAgentWaitData = {
readonly command: string,
readonly title: string,
};
export type StartConversationData = {
readonly label: string,
readonly agent: CreateAgentData,
};
export type StartedConversationData = {
readonly agentActorId: string,
readonly inboxId: string,
};
export type StopPayload = {
readonly event: string,
readonly closingWords: string,
readonly isAfterRefusedStop: boolean,
readonly changedFiles: string[],
};
export type SubagentType = 'journal' | 'native';
export type SwitchAgentAccountData = {
readonly model: string,
readonly effort: string,
readonly isHandover: boolean,
};
export type TextNotice = {
readonly agentActorId: string,
readonly inboxId: string,
readonly notice: string,
};
export type ToolPayload = {
readonly event: string,
readonly tool: string,
readonly command: string,
};
export type TurnDeliveryResource = {
readonly id: string,
readonly actorId: string,
readonly inboxId: string,
readonly causeKey: string,
readonly messageIds: string[],
readonly status: TurnDeliveryStatus,
readonly version: number,
readonly reason: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly inbox: InboxResource | null,
};
export type TurnDeliveryStatus = 'waiting' | 'sending' | 'accepted';
export type UpdateAgentData = {
readonly name?: string,
readonly model?: string,
readonly effort?: string,
};
