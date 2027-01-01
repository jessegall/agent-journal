import { PageActionData, AgentActivityData, SettingGroupData, SectionLinkGroupData, PageComponentData, SettingSearchSectionData, PagePanelData, BreadcrumbData, StateTone, DomainSwitchData } from '../core';
export type ApproveMachineData = {
readonly key: string,
};
export type ApproveRoomData = {
readonly places: number,
readonly memoryBytes: number,
readonly diskBytes: number,
};
export type ChangeMachineLimitData = {
readonly agentsAtOnce: number,
};
export type ConnectLineData = {
readonly command: string | null,
readonly notice: string | null,
};
export type ConnectMachineData = {
readonly name: string,
readonly keyDigest: string,
};
export type EnrollMachineData = {
readonly key: string,
readonly name: string,
readonly places: number,
readonly memoryBytes: number,
readonly diskBytes: number,
readonly door: string,
readonly caller: string,
readonly protocol: number,
};
export type EnrollOutcome = 'taken' | 'line_taken' | 'no_line';
export type LineDraft = {
readonly id: string,
readonly script: string,
readonly programVersion: string,
readonly address: string,
readonly pin: string | null,
};
export type MachineAllowedData = {
readonly allowed: string | null,
readonly asks: string | null,
readonly allow: PageActionData | null,
};
export type MachineConnectionData = {
readonly door: string,
readonly caller: string,
readonly version: string,
readonly protocol: number,
readonly system: string,
readonly docker: string,
readonly places: number,
readonly memoryBytes: number,
readonly diskBytes: number,
readonly updateRefused: string | null,
readonly hasYes: boolean,
readonly clock: number | null,
readonly attended: boolean | null,
readonly byItself: boolean | null,
readonly heardAt: number | null,
};
export type MachineGoneData = {
readonly at: number,
};
export type MachineKeysResource = {
readonly id: string,
readonly journalKeyDigest: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type MachineLineRequestResource = {
readonly id: string,
readonly actorId: string,
readonly machineId: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type MachineLinesData = {
readonly hostsAgents: ConnectLineData | null,
readonly runsProcesses: ConnectLineData | null,
readonly request: MachineRequestData | null,
readonly program: MachineProgramWaitData | null,
};
export type MachineListFilter = 'all' | 'online';
export type MachineLogEntry = {
readonly actorId: string,
readonly type: MachineLogType,
readonly machineId: string | null,
readonly door: string | null,
readonly caller: string | null,
readonly name: string | null,
};
export type MachineLogLineResource = {
readonly id: string,
readonly actorId: string,
readonly machineId: string | null,
readonly type: MachineLogType,
readonly door: string | null,
readonly caller: string | null,
readonly times: number,
readonly fingerprint: string,
readonly lastAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly name: string | null,
};
export type MachineLogType = 'connected' | 'refused' | 'allowed' | 'removed' | 'removed_unclean' | 'somebody_works' | 'nobody_works' | 'takes_by_itself' | 'takes_named_only';
export type MachineNameData = {
readonly name: string,
readonly rename: PageActionData | null,
};
export type MachineNoticeData = {
readonly text: string,
readonly href: string,
};
export type MachineOfferResource = {
readonly id: string,
readonly actorId: string,
readonly machineId: string | null,
readonly programVersion: string,
readonly name: string | null,
readonly places: number | null,
readonly memoryBytes: number | null,
readonly diskBytes: number | null,
readonly door: string | null,
readonly caller: string | null,
readonly requestedAt: string | null,
readonly settledAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly protocol: number,
};
export type MachinePage = {
name: MachineNameData,
rights: MachineRightsData,
presence: MachinePresenceData,
lines: MachineLinesData,
room: MachineRoomLineData,
allowed: MachineAllowedData,
agentActivity: AgentActivityData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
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
export type MachinePresenceData = {
readonly id: string,
readonly hostsAgents: MachineStatusData | null,
readonly runsProcesses: MachineStatusData | null,
readonly updateNotice: string | null,
};
export type MachineProgramResource = {
readonly id: string,
readonly version: string,
readonly listDigest: string | null,
readonly digests: Record<string | number, any>,
readonly state: MachineProgramState,
readonly reason: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type MachineProgramState = 'fetching' | 'kept' | 'refused';
export type MachineProgramWaitData = {
readonly text: string,
readonly retry: PageActionData | null,
};
export type MachineReport = {
readonly machine: undefined,
readonly settings: string | null,
};
export type MachineRequestData = {
readonly name: string | null,
readonly words: string[],
readonly from: string | null,
readonly allowed: string,
readonly approve: PageActionData,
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
readonly updateRefused: string | null,
readonly loadedRoom: MachineRoomData | null,
};
export type MachineRight = 'hosts_agents' | 'runs_processes';
export type MachineRightData = {
readonly isOn: boolean,
readonly connect: PageActionData | null,
readonly stop: PageActionData | null,
};
export type MachineRightsData = {
readonly hostsAgents: MachineRightData,
readonly runsProcesses: MachineRightData,
readonly remove: PageActionData,
};
export type MachineRoomData = {
readonly agents: number,
readonly agentsAtOnce: number,
readonly freeMemoryMegabytes: number,
readonly waitingProcesses: number,
};
export type MachineRoomLineData = {
readonly id: string,
readonly line: string,
readonly agentsAtOnce: number,
readonly changeLimit: PageActionData | null,
};
export type MachineRoomReportData = {
readonly number: number,
readonly places: number,
readonly docker: string,
readonly freeMemoryBytes: number,
readonly freeDiskBytes: number,
readonly at: number | null,
readonly heardAt: number | null,
};
export type MachineRowData = {
readonly id: string,
readonly name: string,
readonly href: string | null,
readonly remove: PageActionData,
};
export type MachineSite = {
readonly origin: string,
readonly fallback: string | null,
readonly pin: string | null,
};
export type MachineStateData = {
readonly workerId: string,
readonly drivers: string[],
readonly memoryMegabytes: number,
readonly freeMemoryMegabytes: number,
readonly freeDiskMegabytes: number,
readonly agentsAtOnce: number | null,
};
export type MachineStatus = 'online' | 'offline' | 'duplicate';
export type MachineStatusData = {
readonly label: string,
readonly tone: StateTone,
readonly since: string | null,
readonly from: string | null,
};
export type MachineTwiceData = {
readonly door: string,
readonly caller: string,
};
export type MachinesPage = {
machines: MachineRowData[],
presences: MachinePresenceData[],
rooms: MachineRoomLineData[],
serviceNotice: MachineNoticeData | null,
lines: MachineLinesData,
removed: string[],
domainSwitch: DomainSwitchData | null,
browserWarning: string | null,
connectMachine: PageActionData,
connectHosting: PageActionData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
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
export type MadeMachineKeys = {
readonly journalKeyReference: string,
readonly journalKeyDigest: string,
readonly orderKeyReference: string,
readonly orderKey: string,
};
export type ProgramAnswer = {
readonly status: number,
readonly reason: string,
};
export type ProgramChoiceData = {
readonly machine: string,
readonly meeting: string,
readonly version: string,
readonly list: string,
readonly signed_at: number,
};
export type ProgramRefusedData = {
readonly reason: string,
};
export type ProgramSystem = 'mac-arm' | 'mac-intel' | 'linux-arm' | 'linux-intel';
export type ProgramTextsData = {
readonly askAttended: string,
readonly askByItself: string,
readonly askLogin: string,
readonly otherJournal: string,
readonly invalid: string,
readonly compare: string,
readonly press: string,
readonly connected: string,
readonly keepOpen: string,
readonly started: string,
readonly lineExpired: string,
readonly unreachable: string,
readonly clockWrong: string,
readonly dockerMissing: string,
readonly dockerOff: string,
};
export type RenameMachineData = {
readonly name: string,
};
export type ScriptParts = {
readonly number: string,
readonly site: MachineSite,
readonly program: SealedProgram,
readonly journalKeyDigest: string,
readonly orderKey: string,
readonly ownerId: string,
readonly ownerName: string,
};
export type SealedProgram = {
readonly version: string,
readonly digests: Record<string, string>,
readonly files: Record<string, string>,
};
export type ServiceDoorsData = {
readonly front: string | null,
readonly network: boolean,
};
export type ServiceLineData = {
readonly meeting: string,
readonly code: string,
readonly until: number,
};
export type ServiceMachineData = {
readonly id: string,
readonly key: string,
readonly events_from: number,
readonly is_online: boolean,
};
export type ServiceReportType = 'enrolled' | 'connected' | 'event' | 'twice' | 'gone' | 'alive';
export type ServiceStateData = {
readonly revision: number,
readonly doors: ServiceDoorsData,
readonly machines: ServiceMachineData[],
readonly lines: ServiceLineData[],
readonly journal_key: string | null,
};
export type SignedRequest = 'yes' | 'program';
export type SignedText = {
readonly text: string,
readonly signature: string,
};
export type YesData = {
readonly machine: string,
readonly meeting: string,
readonly key: string,
readonly signed_at: number,
readonly owner?: string,
};
export const approveRoomLimits = {
    "places": 65535
}
export const changeMachineLimitLimits = {
    "agentsAtOnce": 100
}
export const connectMachineLimits = {
    "name": 60
}
export const enrollMachineLimits = {
    "name": 60,
    "places": 65535,
    "caller": 45,
    "protocol": 2147483647
}
export const machineConnectionLimits = {
    "caller": 45,
    "version": 40,
    "protocol": 2147483647,
    "system": 20,
    "places": 65535,
    "updateRefused": 200
}
export const machineRoomReportLimits = {
    "places": 65535
}
export const machineTwiceLimits = {
    "caller": 45
}
export const renameMachineLimits = {
    "name": 60
}
