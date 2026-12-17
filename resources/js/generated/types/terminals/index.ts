import { ListPageItemData, MenuNoticeData } from '../core';
export type AllowTerminalChatContinuationData = {
readonly continueCode: string,
};
export type ClientCommitData = {
readonly commit: string,
};
export type ContinuationProofData = {
readonly secretDigest: string,
readonly version: number,
};
export type CreateTerminalChatData = {
readonly startCode: string,
readonly tabChoices: Record<string, string>,
readonly skipsPermissions: boolean,
readonly canType: boolean,
};
export type RequestTerminalChatContinuationData = {
readonly continueCode: string,
readonly continueSecretDigest: string,
readonly continueMachine: string,
};
export type StartChatActionData = {
readonly action: string,
readonly values: Record<string, string>,
};
export type StartMenuTabFrame = {
readonly line: string,
readonly tabItems: ListPageItemData[],
};
export type StartNotice = 'not-registered' | 'changed' | 'refused';
export type StartSelection = {
readonly program: string,
readonly account: string,
readonly model: string,
readonly effort: string,
readonly wake: string,
readonly tabChoices: Record<string, string>,
readonly canType: boolean,
readonly skip: string,
readonly name: string,
readonly folder: string,
readonly isGitRepository: boolean,
};
export type StartSettings = {
readonly journalName: string,
readonly projectName: string,
readonly choiceItems: ListPageItemData[],
readonly keys: undefined[],
readonly notices: MenuNoticeData[],
readonly values: Record<string, string>,
readonly refreshValues: Record<string, string>,
};
export type TerminalChatResource = {
readonly id: string,
readonly agentActorId: string,
readonly inboxId: string,
readonly projectId: string,
};
