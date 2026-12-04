export type CloneProgressData = {
readonly percent: number,
readonly received: string,
};
export type FolderSearchData = {
readonly id: string,
readonly name: string,
readonly status: string,
readonly paths: string[],
readonly failedRoots: string[],
readonly shouldNarrow: boolean,
};
export type RepositoryData = {
readonly id: string,
readonly fullName: string,
readonly isPrivate: boolean,
readonly description: string | null,
readonly updatedAt: string | null,
};
export type RepositoryImportData = {
readonly id: string,
readonly repositoryId: string,
readonly fullName: string,
readonly folder: string,
readonly status: string,
readonly hasEnded: boolean,
readonly failure: string | null,
readonly failureOutput: string[],
readonly progress?: CloneProgressData,
readonly stopAddress?: string,
};
export type RepositoryPageData = {
readonly repositories: RepositoryData[],
readonly words: string,
readonly page: number,
readonly hasNextPage: boolean,
};
export type RepositoryPageInput = {
readonly page: number,
readonly words: string,
};
