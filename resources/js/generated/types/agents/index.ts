import { DriverMarkData, AccountLoginResource, ListResultsData, ListFrameData, ListFiltersData, RecordReaderData } from '../core';
export type AccountProviderChoiceData = {
readonly value: string,
readonly mark: DriverMarkData,
readonly signIns: AccountSignInData[],
};
export type AccountSignInData = {
readonly value: string,
readonly isLogin: boolean,
readonly title: string,
readonly line: string,
readonly aside: string,
readonly secretLabel: string | null,
};
export type AccountsIndexPage = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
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
readonly startLoginLabel: string,
readonly startingText: string,
readonly openLinkLabel: string,
readonly deviceCodeText: string,
readonly codeLabel: string,
readonly codeHint: string,
readonly sendCodeLabel: string,
readonly waitingText: string,
readonly failedTitle: string,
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
selectedKey: string | null,
};
export type AgentsIndexPage = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type AgentsPageLayout = {
accountLogins: AccountLoginResource[],
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type CreateAgentData = {
readonly name?: string,
readonly driver: string,
readonly model: string,
readonly accountId?: string,
readonly effort?: string,
readonly projectId?: string,
};
export type UpdateAgentData = {
readonly name?: string,
readonly model?: string,
readonly effort?: string,
};
