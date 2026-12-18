import { DispatchMode, ProjectCheckoutResource } from '../projects';
export type DispatchAgentData = {
readonly name: string,
readonly work: string,
readonly workspaceMode?: DispatchMode,
readonly requestKey?: string,
};
export type DispatchRequest = {
readonly subject: string,
readonly requestDigest: string,
readonly inputDigest: string,
};
export type DispatchedAgentData = {
readonly agent: number,
readonly parent: number,
readonly inboxId: string,
readonly workspaceMode: DispatchMode,
readonly isReadOnly: boolean,
readonly checkout: ProjectCheckoutResource,
};
