import { TerminalMenuItemData, MenuNoticeData, TerminalProcessWorkData } from '../core';
import { TransferChangeData, TransferDirection, TransferStep } from '../projects';
export type AgentLoginData = {
readonly refusal: string,
readonly token: string | null,
};
export type AllowTerminalChatContinuationData = {
readonly continueCode: string,
};
export type ClientCommitData = {
readonly commit: string | null,
readonly digest: string | null,
};
export type ComposeProject = {
readonly branch: string,
readonly name: string,
};
export type ContinuationProofData = {
readonly secretDigest: string,
readonly version: number,
};
export type CopyRemovalData = {
readonly branch: string,
readonly head: string,
readonly files: string[],
readonly isForced: boolean,
};
export type CopyStateData = {
readonly head: string,
readonly files: string[],
readonly fileCount: number,
readonly commits: string[],
readonly commitCount: number,
};
export type CreateTerminalChatData = {
readonly startCode: string,
readonly tabChoices: Record<string, string>,
readonly skipsPermissions: boolean,
readonly canType: boolean,
readonly parentActorId: string | null,
readonly copyBranch: string | null,
readonly isInCopy: boolean,
};
export type DriverLine = {
readonly text: string,
readonly deliveryMethod: string | null,
};
export type FinishedChatType = 'cleaned-up-subagent' | 'deleted-agent' | 'deleted-chat';
export type LineRoom = 'free' | 'full' | 'elsewhere';
export type OpenedLocalRun = {
readonly run: undefined,
readonly token: string,
};
export type PermissionSkip = 'on' | 'off';
export type RefuseTerminalChatContinuationData = {
readonly continueCode: string,
};
export type RequestTerminalChatContinuationData = {
readonly continueCode: string,
readonly continueSecretDigest: string,
readonly continueMachine: string,
readonly isContinueAllowed: boolean,
};
export type StartChatActionData = {
readonly action: string,
readonly values: Record<string, string>,
};
export type StartFolder = 'here' | 'copy';
export type StartItem = 'driver' | 'account' | 'model' | 'effort' | 'wake' | 'skip' | 'folder';
export type StartMenuTabFrame = {
readonly line: string,
readonly tabItems: TerminalMenuItemData[],
};
export type StartNotice = 'not-registered' | 'changed' | 'refused';
export type StartSelection = {
readonly tabChoices: Record<string, string>,
readonly canType: boolean,
readonly folder: string,
readonly isGitRepository: boolean,
readonly wake: string | null,
readonly skip: string | null,
readonly name: string | null,
readonly driver: string | null,
readonly account: string | null,
readonly model: string | null,
readonly effort: string | null,
};
export type StartSettings = {
readonly journalName: string,
readonly projectName: string,
readonly choiceItems: TerminalMenuItemData[],
readonly keys: undefined[],
readonly notices: MenuNoticeData[],
readonly values: Record<string, string>,
readonly refreshValues: Record<string, string>,
};
export type TerminalAgentData = {
readonly name: string,
readonly driver: string,
readonly model: string,
readonly effort: string,
};
export type TerminalAgentStartData = {
readonly session: string,
readonly token: string,
readonly driver: string,
readonly driverLabel: string,
readonly model: string,
readonly effort: string,
readonly skipFlag: string,
readonly branch: string,
readonly startBranch: string,
readonly previousRun: string,
readonly loginKey: string | null,
readonly webFlag: string | null,
};
export type TerminalChatResource = {
readonly id: string,
readonly ownerId: string,
readonly agentActorId: string,
readonly inboxId: string,
readonly projectId: string,
readonly driverRunId: string,
readonly parentActorId: string | null,
readonly startCode: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isConnected: boolean,
readonly connectedUntil: string,
readonly version: number,
readonly continueCode: string | null,
readonly continueSecretDigest: string | null,
readonly continueMachine: string | null,
readonly continueUntil: string | null,
readonly isContinueAllowed: boolean,
readonly skipsPermissions: boolean,
readonly canType: boolean,
readonly copyBranch: string | null,
readonly isInCopy: boolean,
};
export type TerminalUpdateData = {
readonly needsUpdate: boolean,
readonly needsRestart: boolean,
readonly canAsk: boolean,
readonly answer: UpdateAnswer | null,
readonly failure: UpdateFailure | null,
readonly isAsked: boolean,
};
export type TransferChoice = {
readonly change: TransferChangeData,
readonly isChosen: boolean,
};
export type TransferState = {
readonly transferId: string,
readonly direction: TransferDirection,
readonly step: TransferStep,
readonly choices: TransferChoice[],
readonly unsupported: string[],
};
export type UpdateAnswer = 'always' | 'ask';
export type UpdateFailure = 'unreached' | 'damaged' | 'unwritten' | 'refused' | 'unstarted';
export type WaiterAbilities = {
readonly usesSignal: boolean,
readonly takesInterrupts: boolean,
readonly typesSettings: boolean,
readonly room: LineRoom,
};
export type WaiterAction = 'interrupt' | 'settings';
export type WaiterHeader = 'Journal-Poll-Processes' | 'Journal-Takes-Interrupts' | 'Journal-Takes-Wake' | 'Journal-Work-Signal' | 'Journal-Takes-Settings' | 'Journal-Wake-Way' | 'Journal-Live-Processes' | 'Journal-Live-Commands' | 'Journal-Processor-Times' | 'Journal-Machine-Memory' | 'Journal-Container-Memory';
export type WaiterReply = {
readonly work: TerminalProcessWorkData,
readonly headers: Record<string, string>,
readonly line: string | null,
};
export const allowTerminalChatContinuationLimits = {
    "continueCode": 16
}
export const createTerminalChatLimits = {
    "startCode": 64,
    "copyBranch": 100
}
export const refuseTerminalChatContinuationLimits = {
    "continueCode": 16
}
export const requestTerminalChatContinuationLimits = {
    "continueCode": 16,
    "continueSecretDigest": 64,
    "continueMachine": 200
}
export const terminalAgentLimits = {
    "name": 120,
    "driver": 64,
    "model": 64,
    "effort": 16
}
