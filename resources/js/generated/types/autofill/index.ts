import { DialogDraftStatus } from '../core';
export type CreateDraftData = {
readonly dialog: string,
readonly fields: DraftFieldData[],
readonly sentence: string,
};
export type DraftFieldData = {
readonly name: string,
readonly label: string,
};
export type DraftResource = {
readonly id: string,
readonly actorId: string,
readonly dialog: string,
readonly sentence: string,
readonly status: DialogDraftStatus,
readonly values: DraftValueData[],
readonly refusal: string | null,
};
export type DraftValueData = {
readonly name: string,
readonly value: string,
};
export type DrafterChatData = {
readonly accountId: string,
readonly model: string,
readonly effort: string,
};
export type DrafterReply = {
readonly values: Record<string, any>,
};
export type SettleDraftData = {
readonly status: DialogDraftStatus,
readonly values: DraftValueData[],
readonly refusal?: string,
};
