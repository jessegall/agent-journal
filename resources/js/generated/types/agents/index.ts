import { DriverMarkData, ListResultsData, ListFrameData, ListFiltersData, RecordReaderData } from '../core';
export type AccountProviderChoiceData = {
readonly value: string,
readonly mark: DriverMarkData,
readonly methodTitle: string,
readonly methodLine: string,
readonly secretLabel: string,
readonly secretHint: string,
};
export type AccountsIndexPage = {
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
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type AgentsIndexPage = {
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type AgentsPageLayout = {
addAccount?: AddAccountDialogData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type CreateAgentData = {
readonly name: string,
readonly driver: string,
readonly model: string,
readonly accountId?: string,
readonly effort?: string,
readonly projectId?: string,
};
export type UpdateAgentData = {
readonly name: string,
};
