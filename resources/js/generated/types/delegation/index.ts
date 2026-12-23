import { DispatchMode } from '../projects';
export type DispatchAgentData = {
readonly role: string,
readonly work: string,
readonly model?: string,
readonly effort?: string,
readonly workspaceMode?: DispatchMode,
readonly requestKey?: string,
readonly task?: string,
readonly image?: string,
};
export type DispatchRequest = {
readonly subject: string,
readonly requestDigest: string,
readonly inputDigest: string,
};
export type DispatchedAgentData = {
readonly agentId: string,
readonly name: string,
readonly parentId: string,
readonly inboxId: string,
readonly workspaceMode: DispatchMode,
readonly isReadOnly: boolean,
readonly checkout: undefined | null,
};
