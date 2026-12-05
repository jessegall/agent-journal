import { SetupCursorData } from '../setups';
export type ReporterRunResource = {
readonly id: string,
readonly windowFrom: string,
readonly windowUntil: string,
readonly status: ReporterRunStatus,
readonly reportId: string | null,
};
export type ReporterRunStatus = 'running' | 'filed';
export type ReporterSwitchData = {
readonly owner: string,
readonly group: string,
readonly revision: number,
readonly isOn: boolean,
};
export type UpdateReportsSetupPage = {
title: string,
line: string,
onLine: string,
turnOnLabel: string,
finishLabel: string,
readonly cursor: SetupCursorData,
readonly reporter: ReporterSwitchData,
};
