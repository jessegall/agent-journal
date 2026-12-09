import { NumberGroupResource } from '../core';
export type MemoryResource = {
readonly id: string,
readonly numberGroupId: string,
readonly number: number,
readonly text: string,
readonly weight: number,
readonly revision: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly numberGroup?: NumberGroupResource,
actorType: string,
actorId: string,
};
export type MemoryWeightLimit = 0 | 1 | 10;
