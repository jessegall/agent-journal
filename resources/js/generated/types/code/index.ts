import { MenuData, TextWordsOfferData, BreadcrumbData } from '../core';
import { ProjectQuestionType, ProjectFolderData, ProjectFileData, ProjectReadRefusal, ProjectNamesData, ProjectTextData, ProjectUsagesData } from '../projects';
export type ChatCodePage = {
title: string,
isFullScreen: boolean,
place: CodePlaceData,
readLimits: CodeReadLimitsData,
tabMenu: MenuData,
project: CodeProjectData | null,
chatPlace: CodeChatPlaceData | null,
wordsOffers: TextWordsOfferData[],
comments: CodeWordsData[],
isReading?: boolean,
isSearching?: boolean,
hasProgram: boolean,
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
readonly names: ProjectNamesData | null,
readonly text: ProjectTextData | null,
readonly usages: ProjectUsagesData | null,
};
export type CodeChatChoiceResource = {
readonly id: string,
readonly projectId: string,
readonly actorId: string,
readonly inboxId: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type CodeChatData = {
readonly inboxId: string,
readonly label: string,
readonly agentName: string | null,
};
export type CodeChatPlaceData = {
readonly chosen: CodeChatData | null,
readonly chooseHref: string,
readonly sendHref: string,
readonly sharedIds: string[],
readonly newChatHref: string,
};
export type CodeCommentData = {
readonly text: string,
readonly block: string,
readonly path: string,
readonly firstLine: number,
readonly code: string,
readonly isQuestion: boolean,
readonly quote: string | null,
readonly quoteBefore: string | null,
readonly quoteAfter: string | null,
readonly quoteStart: number | null,
};
export type CodeCommentResource = {
readonly id: string,
readonly projectId: string,
readonly inboxId: string,
readonly messageId: string,
readonly actorId: string,
readonly path: string,
readonly firstLine: number,
readonly code: string,
readonly quote: string | null,
readonly quoteBefore: string | null,
readonly quoteAfter: string | null,
readonly quoteStart: number | null,
readonly isQuestion: boolean,
readonly isResolved: boolean,
readonly createdAt: string,
readonly updatedAt: string,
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
readLimits: CodeReadLimitsData,
tabMenu: MenuData,
project: CodeProjectData | null,
chatPlace: CodeChatPlaceData | null,
wordsOffers: TextWordsOfferData[],
comments: CodeWordsData[],
isReading?: boolean,
isSearching?: boolean,
hasProgram: boolean,
answers?: CodeAnswerData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CodePlaceData = {
readonly address: string,
readonly backLabel: string,
readonly backHref: string,
readonly quoteSource: string,
readonly folders: CodeFolderData[],
};
export type CodeProjectData = {
readonly id: string,
readonly name: string,
readonly branch: string | null,
readonly filesKey: string,
};
export type CodeReadLimitsData = {
readonly mostFolders: number,
readonly mostFiles: number,
};
export type CodeReplyData = {
readonly text: string,
};
export type CodeSearchData = {
readonly handle: string,
readonly query: string,
readonly recent: string[],
readonly folder: string | null,
readonly near: string | null,
readonly cursor: string | null,
readonly withBuilt: boolean,
readonly again: boolean,
readonly inText: boolean,
readonly matchCase: boolean,
readonly wholeWords: boolean,
readonly found: number,
readonly usagesOf: string | null,
readonly line: number,
readonly column: number,
readonly choice: number,
readonly ending: string | null,
};
export type CodeTabChoice = 'close' | 'closeOthers' | 'closeLeft' | 'closeRight' | 'closeAll' | 'copyPath' | 'showInFiles';
export type CodeTabMenuActionData = {
readonly choice: CodeTabChoice,
type: string,
};
export type CodeWordsData = {
readonly key: string,
readonly authorName: string,
readonly time: string,
readonly text: string,
readonly html: string,
readonly path: string,
readonly isQuestion: boolean,
readonly firstLine: number,
readonly quote: string | null,
readonly quoteBefore: string | null,
readonly quoteAfter: string | null,
readonly quoteStart: number | null,
readonly replyHref: string | null,
readonly resolveHref: string | null,
readonly reopenHref: string | null,
};
export type ProjectCodePage = {
title: string,
isFullScreen: boolean,
place: CodePlaceData,
readLimits: CodeReadLimitsData,
tabMenu: MenuData,
project: CodeProjectData | null,
chatPlace: CodeChatPlaceData | null,
wordsOffers: TextWordsOfferData[],
comments: CodeWordsData[],
isReading?: boolean,
isSearching?: boolean,
hasProgram: boolean,
answers?: CodeAnswerData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export const codeCommentLimits = {
    "text": 20000,
    "block": 100000,
    "path": 1024,
    "firstLine": 1000000,
    "code": 100000,
    "quote": 1000,
    "quoteBefore": 32,
    "quoteAfter": 32
}
export const codeReplyLimits = {
    "text": 20000
}
