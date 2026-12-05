import { SetupCursorData } from '../setups';
import { SetupStepLayoutData } from '../core';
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
newLabel: string,
onLine: string,
turnOnLabel: string,
readonly reporter: ReporterSwitchData,
cursor: SetupCursorData,
layout: SetupStepLayoutData,
};
