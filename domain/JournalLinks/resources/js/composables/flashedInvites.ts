import type { InvitePreviewData, MadeInviteData } from "@generated/types/journallinks";

type FlashedInvites = {
    madeJournalInvite?: MadeInviteData;
    readJournalInvite?: InvitePreviewData;
};

/** The invite the user just made, with its link, among the flashed values of a page. */
export function madeInviteIn(flash: unknown): MadeInviteData | null {
    return (flash as FlashedInvites | null)?.madeJournalInvite ?? null;
}

/** The invite in the link the user just pasted, among the flashed values of a page. */
export function readInviteIn(flash: unknown): InvitePreviewData | null {
    return (flash as FlashedInvites | null)?.readJournalInvite ?? null;
}
