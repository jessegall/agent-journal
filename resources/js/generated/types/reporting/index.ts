import { ListPageItemData, SetupStepLayoutData } from '../core';
import { IntegerChoiceOptionData } from '../settings';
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
readonly intervalHours?: number,
};
export type UpdateReportsSetupPage = {
switchItem: ListPageItemData,
intervalItem: ListPageItemData,
intervalOptions: IntegerChoiceOptionData[],
readonly reporter: ReporterSwitchData,
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
