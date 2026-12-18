import { DialogDraftStatus } from '../core';
import { InboxResource } from '../inboxes';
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
readonly inboxId: string | null,
readonly dialog: string,
readonly fields: DraftFieldData[],
readonly sentence: string,
readonly status: DialogDraftStatus,
readonly values: DraftValueData[],
readonly refusal: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly inbox: InboxResource | null,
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
export type UpdateDraftData = {
readonly status: DialogDraftStatus,
readonly values: DraftValueData[],
};
