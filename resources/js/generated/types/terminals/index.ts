import { ListPageItemData, MenuKeyData, PageNoticeData } from '../core';
export type ContinuationProofData = {
readonly secretDigest: string,
readonly version: number,
};
export type CreateTerminalChatData = {
readonly startCode: string,
readonly tabChoices: Record<string, string>,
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
export type StartSelection = {
readonly program: string,
readonly account: string,
readonly model: string,
readonly effort: string,
readonly tabChoices: Record<string, string>,
};
export type StartSettings = {
readonly journalName: string,
readonly projectName: string,
readonly choiceItems: ListPageItemData[],
readonly keys: MenuKeyData[],
readonly notices: PageNoticeData[],
readonly values: Record<string, string>,
};
export type TerminalChatResource = {
readonly id: string,
readonly agentActorId: string,
readonly inboxId: string,
readonly projectId: string,
};
export type TerminalProgram = {
readonly command: string,
readonly label: string,
readonly models: string[],
readonly efforts: string[],
readonly defaultModel: string,
readonly defaultEffort: string,
};
