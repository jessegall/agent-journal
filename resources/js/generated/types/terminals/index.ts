import { ListPageItemData, MenuKeyData } from '../core';
export type CreateTerminalChatData = {
readonly startCode: string,
};
export type StartSettings = {
readonly journalName: string,
readonly projectName: string,
readonly choiceItems: ListPageItemData[],
readonly keys: MenuKeyData[],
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
