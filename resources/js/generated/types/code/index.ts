import { BreadcrumbData } from '../core';
import { ProjectQuestionType, ProjectFolderData, ProjectFileData, ProjectReadRefusal } from '../projects';
export type ChatCodePage = {
title: string,
isFullScreen: boolean,
place: CodePlaceData,
project: CodeProjectData | null,
isReading?: boolean,
answers?: CodeAnswerData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatWorker = {
readonly agent: undefined,
readonly projectId: string,
};
export type CodeAnswerData = {
readonly type: ProjectQuestionType,
readonly path: string,
readonly folder: ProjectFolderData | null,
readonly file: ProjectFileData | null,
readonly refusal: ProjectReadRefusal | null,
};
export type CodeFolderData = {
readonly label: string,
readonly address: string,
readonly isShown: boolean,
};
export type CodePageLayout = {
title: string,
isFullScreen: boolean,
place: CodePlaceData,
project: CodeProjectData | null,
isReading?: boolean,
answers?: CodeAnswerData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CodePlaceData = {
readonly address: string,
readonly backLabel: string,
readonly backHref: string,
readonly folders: CodeFolderData[],
};
export type CodeProjectData = {
readonly id: string,
readonly name: string,
readonly branch: string | null,
readonly filesKey: string,
};
export type ProjectCodePage = {
title: string,
isFullScreen: boolean,
place: CodePlaceData,
project: CodeProjectData | null,
isReading?: boolean,
answers?: CodeAnswerData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
