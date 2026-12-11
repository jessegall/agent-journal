import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateQuestionData = {
readonly title: string,
readonly context: string,
};
export type QuestionResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly context: string,
readonly answer: string | null,
readonly status: QuestionStatus,
};
export type QuestionShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type QuestionStatus = 'open' | 'answered' | 'withdrawn';
export type QuestionsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type QuestionsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateQuestionData = {
readonly title?: string,
readonly context?: string,
readonly answer?: string,
readonly status?: QuestionStatus,
};
