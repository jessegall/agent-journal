import { WorkspaceMode } from '../projects';
export type BeforeDispatchConditionData = {
readonly tool: string | null,
readonly key: string,
};
export type BulkStartOutcome = {
readonly started: StartedJob[],
readonly refused: RefusedJob[],
};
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
readonly machine?: string,
readonly commit?: string,
readonly project?: string,
readonly startsIn: DispatchPlace,
};
export type DispatchPlace = 'where_parent_works' | 'docker';
export type DispatchRequest = {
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
readonly placement: string | null,
};
export type DispatchedRecord = {
readonly record: undefined,
readonly text: string,
readonly holderRevision: number,
};
export type PlannedDispatch = {
readonly data: DispatchAgentData,
readonly model: string,
readonly isChosenModel: boolean,
};
export type RefusedJob = {
readonly place: number,
readonly role: string,
readonly reason: string,
};
export type StartAgentData = {
readonly parent: string,
readonly profile: string,
readonly role: string,
readonly work: string,
};
export type StartedJob = {
readonly role: string,
readonly agentId: string,
readonly name: string,
readonly inboxId: string,
};
export const beforeDispatchConditionLimits = {
    "key": 80
}
export const dispatchAgentLimits = {
    "role": 120,
    "work": 20000,
    "model": 64,
    "effort": 32,
    "requestKey": 120,
    "task": 120,
    "image": 120,
    "provider": 32,
    "machine": 60,
    "project": 26
}
