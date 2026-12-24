import { WorkspaceMode } from '../projects';
export type DispatchAgentData = {
readonly role: string,
readonly work: string,
readonly model?: string,
readonly effort?: string,
readonly workspaceMode?: WorkspaceMode,
readonly requestKey?: string,
readonly task?: string,
readonly image?: string,
readonly provider?: string,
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
readonly workspaceMode: WorkspaceMode,
readonly isReadOnly: boolean,
readonly checkout: undefined | null,
readonly provider: string | null,
readonly model: string | null,
readonly effort: string | null,
};
export type StartSubagentData = {
readonly parent: string,
readonly profile: string,
readonly role: string,
readonly work: string,
};
