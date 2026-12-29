import { PageActionData, SettingGroupData, SectionLinkGroupData, PageComponentData, SettingSearchSectionData, PagePanelData, BreadcrumbData } from '../core';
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
export type MachineKeysResource = {
readonly id: string,
readonly journalKeyDigest: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type MachineListFilter = 'all' | 'online';
export type MachineReport = {
readonly machine: undefined,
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
readonly loadedRoom: MachineRoomData | null,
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
readonly rename: PageActionData | null,
};
export type MachineSite = {
readonly origin: string,
readonly fallback: string | null,
readonly pin: string | null,
readonly page: string | null,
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
export type MachinesPage = {
machines: MachineRowData[],
line: ConnectLineData | null,
connectMachine: PageActionData,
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
export type ProgramChoiceData = {
readonly machine: string,
readonly meeting: string,
readonly version: string,
readonly list: string,
readonly signed_at: number,
};
export type RenameMachineData = {
readonly name: string,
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
};
export const changeMachineLimitLimits = {
    "agentsAtOnce": 100
}
export const connectMachineLimits = {
    "name": 60
}
export const renameMachineLimits = {
    "name": 60
}
