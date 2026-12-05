export type MemoryResource = {
readonly id: string,
readonly numberGroupId: string,
readonly number: number,
readonly actorType: string,
readonly actorId: string,
readonly text: string,
readonly weight: number,
readonly revision: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type MemoryWeightLimit = 0 | 1 | 10;
