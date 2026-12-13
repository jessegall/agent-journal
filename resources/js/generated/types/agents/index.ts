import { DriverMarkData, AccountSignInData, ReaderStateData, PageActionData, CreationFormData, ReaderFieldData, ReaderSectionData, RecordReaderData, AccountLoginResource, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData, SetupStepLayoutData, SetupHeaderData, Icon } from '../core';
export type AccountProviderChoiceData = {
readonly value: string,
readonly mark: DriverMarkData,
readonly signIns: AccountSignInData[],
};
export type AccountReaderData = {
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
export type AccountShowPage = {
reader?: RecordReaderData,
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type AccountsIndexPage = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type AccountsPageLayout = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type AccountsSetupPage = {
skipLabel: string,
connectedState: string,
anotherLabel: string,
continueLabel: string,
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
connectedLayout?: SetupStepLayoutData,
accounts?: {
name: string,
program: string,
}[],
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type AddAccountDialogData = {
readonly dialog: string,
readonly title: string,
readonly providers: AccountProviderChoiceData[],
readonly providerLabel: string,
readonly methodLabel: string,
readonly chooseHint: string,
readonly nameLabel: string,
readonly nameHint: string,
readonly continueLabel: string,
readonly backLabel: string,
readonly connectLabel: string,
readonly connectedTitle: string,
readonly doneLabel: string,
readonly url: string,
readonly loginUrl: string,
readonly startingText: string,
readonly openLinkLabel: string,
readonly deviceCodeText: string,
readonly codeLabel: string,
readonly codeHint: string,
readonly sendCodeLabel: string,
readonly waitingText: string,
readonly failedTitle: string,
readonly tryAgainLabel: string,
};
export type AgentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type AgentListItemData = {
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
export type AgentReaderData = {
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
export type AgentResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly driver: string,
readonly model: string,
};
export type AgentShowPage = {
reader?: RecordReaderData,
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type AgentsIndexPage = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type AgentsPageLayout = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type CreateAgentData = {
readonly name?: string,
readonly driver: string,
readonly model: string,
readonly effort: string,
};
export type StartAgentWaitData = {
readonly command: string,
readonly title: string,
};
export type SwitchAgentAccountData = {
readonly model: string,
readonly effort: string,
};
export type UpdateAgentData = {
readonly name?: string,
readonly model?: string,
readonly effort?: string,
};
