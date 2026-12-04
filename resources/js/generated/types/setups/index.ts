import { ListPageLayoutData } from '../core';
export type ReadyPage = {
title: string,
line: string,
finishLabel: string,
readonly cursor: SetupCursorData,
};
export type SetupCursorData = {
readonly runId: string,
readonly revision: number,
readonly setupTitle: string,
readonly position: number,
readonly stepCount: number,
readonly dismissLabel: string,
};
export type SetupRunResource = {
readonly id: string,
readonly setupKey: string,
readonly stepKey: string,
readonly status: SetupStatus,
readonly revision: number,
readonly generation: number,
readonly restartedAt: string | null,
readonly dismissedAt: string | null,
readonly completedAt: string | null,
};
export type SetupStatus = 'open' | 'dismissed' | 'completed';
export type SetupsPage = {
layout: ListPageLayoutData,
};
export type WelcomePage = {
title: string,
line: string,
choice: string,
choiceLabel: string,
readonly cursor: SetupCursorData,
};
