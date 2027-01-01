import { BreadcrumbData, StateTone } from '../core';
export type DemoAddressCheck = 'reach' | 'cookies' | 'site';
export type DemoContainersData = {
readonly runNumber: number,
readonly appContainerId: string,
readonly relayContainerId: string | null,
};
export type DemoDataChoice = 'fresh';
export type DemoFailure = 'no_answer' | 'app_exited' | 'missing_limit' | 'image_unavailable' | 'no_room';
export type DemoFailureData = {
readonly runNumber: number,
readonly failure: DemoFailure,
readonly detail: string | null,
readonly output: string | null,
};
export type DemoGrant = {
readonly demoId: string,
readonly runNumber: number,
readonly actorId: string,
readonly sessionId: string,
};
export type DemoLaunchData = {
readonly state: DemoState,
readonly step: DemoStep,
readonly reason: string | null,
readonly canWake: boolean,
};
export type DemoOpenPage = {
isFullScreen: boolean,
launch: DemoLaunchData,
name: string,
isWakingVisit: boolean,
canStart: boolean,
isExpired: boolean,
failedCheck: DemoAddressCheck | null,
exchangeHref: string,
probeHref: string,
wakeHref: string,
startHref: string,
ticketHref: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DemoResource = {
readonly id: string,
readonly projectId: string,
readonly actorId: string,
readonly appContainerId: string | null,
readonly relayContainerId: string | null,
readonly commit: string,
readonly name: string,
readonly file: string,
readonly service: string,
readonly port: number,
readonly data: DemoDataChoice,
readonly slug: string,
readonly hostName: string,
readonly state: DemoState,
readonly step: DemoStep,
readonly runNumber: number,
readonly stopReason: DemoStopReason | null,
readonly failure: DemoFailure | null,
readonly failureDetail: string | null,
readonly startedAt: undefined | null,
readonly lastActivityAt: undefined | null,
readonly deadlineAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly sourceBytes: number,
};
export type DemoRoute = {
readonly launch: string | null,
readonly cookies: string[],
readonly socket: string | null,
readonly demoId: string | null,
readonly runNumber: number | null,
};
export type DemoRunData = {
readonly runNumber: number,
};
export type DemoShowData = {
readonly state: DemoState,
readonly stateLabel: string,
readonly tone: StateTone,
};
export type DemoShowPage = {
demo: DemoShowData,
name: string,
canManage: boolean,
projectName: string,
projectHref: string,
openHref: string,
startHref: string,
stopHref: string,
deleteHref: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DemoStartCause = 'manager' | 'visit';
export type DemoState = 'made' | 'starting' | 'running' | 'idle' | 'stopped' | 'failed' | 'deleted';
export type DemoStep = 'waiting' | 'starting' | 'checking';
export type DemoStopReason = 'quiet' | 'maximum_time' | 'by_hand' | 'low_memory' | 'docker_disabled';
export type DemoTicketResource = {
readonly id: string,
readonly demoId: string,
readonly actorId: string,
readonly sessionId: string,
readonly digest: string,
readonly runNumber: number,
readonly journalOrigin: string,
readonly doorOrigin: string,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type MakeDemoData = {
readonly commit: string,
readonly name: string,
readonly file: string,
readonly service: string,
readonly port: number,
readonly data: DemoDataChoice,
};
export const makeDemoLimits = {
    "name": 80,
    "file": 200
}
