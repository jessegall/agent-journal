import { PageActionData, SettingGroupData, SectionLinkGroupData, PageComponentData, SettingSearchSectionData, PagePanelData, BreadcrumbData, TerminalMenuItemData, MenuNoticeData, TerminalProcessWorkData } from '../core';
import { BundleSource, TransferChangeData, TransferDirection, TransferStep } from '../projects';
export type AgentLoginData = {
readonly refusal: string,
readonly token: string | null,
};
export type AllowTerminalChatContinuationData = {
readonly continueCode: string,
};
export type AtApprovedTerminal = {
readonly chatId: string,
readonly project: undefined,
readonly tokenHash: string,
readonly proof: ContinuationProofData,
readonly registration: TerminalRegistration,
};
export type AtPreviousHost = {
readonly chatId: string,
readonly lastRunId: string,
readonly version: number,
};
export type ChangeMachineLimitData = {
readonly agentsAtOnce: number,
};
export type ClientCommitData = {
readonly commit: string | null,
readonly digest: string | null,
};
export type ComposeProject = {
readonly branch: string,
readonly name: string,
};
export type ConnectLineData = {
readonly command: string | null,
readonly notice: string | null,
};
export type ConnectMachineData = {
readonly name: string,
readonly keyDigest: string,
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
readonly hasTerminalWindow: boolean,
};
export type DriverLine = {
readonly text: string,
readonly deliveryMethod: string | null,
};
export type FinishedChatType = 'cleaned-up-subagent' | 'deleted-agent' | 'deleted-chat';
export type FromSnapshot = {
readonly reservationId: string,
readonly sourceRunId: string,
readonly destinationId: string,
readonly commit: string,
readonly version: number,
};
export type HeadlessStart = {
readonly host: TerminalChatResource,
readonly project: undefined,
readonly provider: string,
readonly role: string,
readonly isWriter: boolean,
readonly executionHost: string | null,
};
export type InTerminal = {
readonly project: undefined,
readonly chat: CreateTerminalChatData,
readonly tokenHash: string,
readonly registration: TerminalRegistration,
readonly executionHost: string | null,
readonly linkedFolder: string | null,
};
export type LineRoom = 'free' | 'full' | 'elsewhere';
export type MachineAgentResource = {
readonly id: string,
readonly machineId: string,
readonly terminalChatId: string,
readonly projectId: string,
readonly runId: string,
readonly sourceRunId: string,
readonly outboundBundleId: string | null,
readonly returnBundleId: string | null,
readonly startCommit: string | null,
readonly state: MachineAgentState,
readonly createdAt: string,
readonly updatedAt: string,
readonly endedAt: string | null,
readonly waitReportedAt: string | null,
readonly preparation: MachinePreparationData | null,
readonly move: MachineMoveData | null,
};
export type MachineAgentRowData = {
readonly runId: string,
readonly name: string,
readonly status: string,
readonly project: string,
readonly driver: string,
};
export type MachineAgentState = 'preparing' | 'ready' | 'running' | 'moving' | 'stopping' | 'stopped' | 'ready_to_merge' | 'refused';
export type MachineAgentWork = {
readonly runId: string,
readonly sourceRunId: string,
readonly start: TerminalAgentStartData,
readonly outboundBundleId: string,
readonly returnBundleId: string,
readonly commit: string | null,
};
export type MachineChatStatus = {
readonly text: string,
readonly detail: string | null,
readonly stop: PageActionData | null,
};
export type MachineCopyStart = {
readonly provider: string,
readonly role: string,
readonly source: BundleSource,
readonly returnToProject: boolean,
readonly parent: undefined | null,
readonly commit: string | null,
};
export type MachineDestination = {
readonly machine: MachineResource,
readonly project: undefined,
readonly copy: MachineCopyStart,
readonly ownerId: string,
};
export type MachineListFilter = 'all' | 'online';
export type MachineMove = {
readonly machine: MachineResource,
readonly provider: string,
readonly place: FromSnapshot,
};
export type MachineMoveData = {
readonly destinationId: string,
readonly requestedAt: string,
readonly useSavedSnapshot: boolean,
readonly snapshot: string | null,
readonly previousState: MachineAgentState,
readonly refusedSince: string | null,
};
export type MachinePreparationData = {
readonly runId: string,
readonly result: MachinePreparationResult,
readonly output: string | null,
};
export type MachinePreparationResult = 'success' | 'failed';
export type MachinePrivateFilesData = {
readonly bundleId: string,
readonly bytes: number,
readonly digest: string,
readonly paths: string[],
};
export type MachineProjectData = {
readonly projectId: string,
readonly bundleId: string,
readonly returnId: string,
readonly branch: string,
readonly commit: string,
readonly bytes: number,
readonly digest: string,
readonly extras: MachinePrivateFilesData | null,
readonly prepareCommand: string | null,
readonly snapshot: boolean,
};
export type MachineReadingData = {
readonly workerId: string,
readonly drivers: string[],
readonly memoryMegabytes: number,
readonly freeMemoryMegabytes: number,
readonly freeDiskMegabytes: number,
readonly started: string[],
readonly running: string[],
readonly stopped: string[],
readonly wantsUpdate: boolean,
readonly preparations: MachinePreparationData[],
readonly agentsAtOnce: number | null,
readonly workerDigest: string | null,
};
export type MachineReplyData = {
readonly status: MachineStatus,
readonly label: string,
readonly name: string,
readonly start: TerminalAgentStartData | null,
readonly clientDigest: string | null,
readonly project: MachineProjectData | null,
readonly agents: MachineAgentRowData[],
readonly stops: string[],
readonly stopped: string[],
readonly room: MachineRoomData,
readonly prepared: string[],
readonly workerUpdate: MachineWorkerUpdateData | null,
readonly snapshotRuns: string[],
readonly settings: string | null,
};
export type MachineResource = {
readonly id: string,
readonly actorId: string,
readonly name: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly drivers: string[],
readonly isOnline: boolean,
readonly status: MachineStatus,
readonly room: MachineRoomData,
};
export type MachineRoomData = {
readonly agents: number,
readonly agentsAtOnce: number,
readonly freeMemoryMegabytes: number,
readonly waitingProcesses: number,
};
export type MachineRowData = {
readonly id: string,
readonly name: string,
readonly status: string,
readonly remove: PageActionData,
readonly room: MachineRoomData,
readonly roomLine: string,
readonly changeLimit: PageActionData | null,
};
export type MachineRunNotice = object;
export type MachineSite = {
readonly origin: string,
readonly fallback: string | null,
readonly pin: string | null,
readonly page: string | null,
};
export type MachineStatus = 'online' | 'offline' | 'duplicate';
export type MachineWorkerUpdateData = {
readonly digest: string,
readonly script: string | null,
};
export type MachinesPage = {
machines: MachineRowData[],
line: ConnectLineData | null,
connectMachine: PageActionData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MoveMachineAgentData = {
readonly machine: string,
readonly useSavedSnapshot: boolean,
readonly message: string | null,
};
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
readonly skipFlag: string | null,
readonly branch: string | null,
readonly startBranch: string | null,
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
readonly hasTerminalWindow: boolean,
};
export type TerminalRegistration = {
readonly digest: string,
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
export const changeMachineLimitLimits = {
    "agentsAtOnce": 100
}
export const connectMachineLimits = {
    "name": 60
}
export const createTerminalChatLimits = {
    "startCode": 64,
    "copyBranch": 100
}
export const machinePreparationLimits = {
    "output": 4096
}
export const machineReadingLimits = {
    "drivers": 16,
    "memoryMegabytes": 2147483647,
    "freeMemoryMegabytes": 2147483647,
    "freeDiskMegabytes": 2147483647,
    "preparations": 20
}
export const moveMachineAgentLimits = {
    "machine": 60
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
    "model": 64,
    "effort": 16
}
