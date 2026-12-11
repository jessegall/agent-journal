import { ListResultsData, ListFrameData, ListFiltersData, RecordReaderData } from '../core';
export type CreateMemoryData = {
readonly text: string,
readonly weight: number,
};
export type MemoryIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type MemoryPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type MemoryResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly weight: number,
readonly status: MemoryStatus,
};
export type MemoryShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type MemoryStatus = 'active' | 'faded';
export type UpdateMemoryData = {
readonly text?: string,
readonly weight?: number,
readonly status?: MemoryStatus,
};
export type WeighMemoriesData = {
readonly weights: Record<string, number>,
};
