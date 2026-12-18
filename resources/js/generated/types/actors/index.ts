export type ActorResource = {
readonly id: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly name: string | null,
};
export type UpdateActorData = {
readonly name: string,
};
