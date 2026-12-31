import type { DialogReferenceData } from "@generated/types/core";
import { forgetStored, keepStored, readStored } from "@shared/browserStorage";

const KEY = "core.share-return";
const MINUTES = 10;
const RECORD = /^[a-z-]+:[0-9a-z]+$/i;

/** The record and version someone was sharing when they went to set something up. */
export type ShareReturn = {
    reference: DialogReferenceData;
    type: string;
    id: string;
    version: number;
    until: number;
};

/** Keeps what was being shared for this tab, for ten minutes. */
export function rememberShare(reference: DialogReferenceData, version: number): void {
    const [type, id] = (reference.recordId ?? "").split(":");
    const until = Date.now() + MINUTES * 60_000;

    keepStored("session", KEY, JSON.stringify({ reference, type, id, version, until }));
}

/** What was being shared; null when nothing was, when it is too old or when it names no record and version. */
export function waitingShare(): ShareReturn | null {
    const stored = readStored("session", KEY);

    if (stored === null) return null;

    const kept = parse(stored);

    if (kept === null) forgetShare();

    return kept;
}

/** Lets go of it, once it is used or cancelled. */
export function forgetShare(): void {
    forgetStored("session", KEY);
}

function parse(stored: string): ShareReturn | null {
    try {
        const kept = JSON.parse(stored) as ShareReturn;
        const isRecord = RECORD.test(kept.reference?.recordId ?? "");
        const isVersion = Number.isInteger(kept.version) && kept.version > 0;

        return isRecord && isVersion && kept.until > Date.now() ? kept : null;
    } catch (error) {
        console.warn("The kept share could not be read.", error);

        return null;
    }
}
