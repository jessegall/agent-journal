import { forgetStored, keepStored, readStored, readStoredJson, storedKeys } from "@shared/browserStorage";
import type { HistoryScope } from "@shared/scopedHistoryKey";

/**
 * The text of a script a writer typed and did not save, kept in this browser for each viewer, each script and each tab,
 * so it is there again when the same viewer comes back.
 */

const DRAFT_PREFIX = "script-draft:";

const TAB_KEY = "script-draft-tab";

export type ScriptDraft = {
    text: string;
    base: string;
    at: number;
};

/**
 * The name of this tab, the same after a reload; a browser that denies its storage has it until the reload.
 */
const TAB_NAME = keptTabName();

function keptTabName(): string {
    const name = readStored("session", TAB_KEY) ?? newTabName();

    keepStored("session", TAB_KEY, name);

    return name;
}

/**
 * Made of random bytes, as a browser gives no randomUUID on a plain http address.
 */
function newTabName(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));

    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
}

function prefixOf(scope: HistoryScope, scriptId: string): string {
    const owner = encodeURIComponent(JSON.stringify([scope.viewer ?? null, scope.authority]));

    return `${DRAFT_PREFIX}${owner}:${scriptId}:`;
}

function draftAt(key: string): ScriptDraft | null {
    return readStoredJson("local", key, (decoded) => decoded as ScriptDraft | null);
}

/**
 * The text this viewer typed for the script in this tab, or else the newest of any tab of this browser; none when there
 * is none.
 */
export function draftFor(scope: HistoryScope, scriptId: string): ScriptDraft | null {
    const typedHere = draftAt(`${prefixOf(scope, scriptId)}${TAB_NAME}`);

    if (typedHere) return typedHere;

    const drafts = storedKeys("local", prefixOf(scope, scriptId))
        .map(draftAt)
        .filter((draft): draft is ScriptDraft => draft !== null);

    return drafts.sort((left, right) => right.at - left.at)[0] ?? null;
}

/**
 * Keeps the typed text for the script in this tab; gives whether the browser kept it.
 */
export function keepDraft(scope: HistoryScope, scriptId: string, text: string, base: string): boolean {
    const draft: ScriptDraft = { text, base, at: Date.now() };

    return keepStored("local", `${prefixOf(scope, scriptId)}${TAB_NAME}`, JSON.stringify(draft));
}

/**
 * Drops this viewer's texts kept for the script that hold what was saved; a different text stays.
 */
export function dropDrafts(scope: HistoryScope, scriptId: string, savedText: string): void {
    storedKeys("local", prefixOf(scope, scriptId))
        .filter((key) => draftAt(key)?.text === savedText)
        .forEach((key) => forgetStored("local", key));
}

/**
 * Drops the text this tab kept for the script, as the text it was typed against is no longer the saved one.
 */
export function retireDraft(scope: HistoryScope, scriptId: string): void {
    forgetStored("local", `${prefixOf(scope, scriptId)}${TAB_NAME}`);
}

export type StartingCopy = Pick<ScriptDraft, "text" | "base">;

/**
 * The text the editor opens with and the saved text it was typed on: what this viewer left unsaved, or else the script
 * as it is saved.
 */
export function startingCopyOf(scope: HistoryScope, scriptId: string, source: string): StartingCopy {
    const draft = draftFor(scope, scriptId);

    if (draft === null || draft.text === source) return { text: source, base: source };

    return { text: draft.text, base: draft.base };
}
