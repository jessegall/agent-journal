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
    const name = storedTabName() ?? newTabName();

    try {
        sessionStorage.setItem(TAB_KEY, name);
    } catch {
        return name;
    }

    return name;
}

function storedTabName(): string | null {
    try {
        return sessionStorage.getItem(TAB_KEY);
    } catch {
        return null;
    }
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

function draftKeysOf(scope: HistoryScope, scriptId: string): string[] {
    const start = prefixOf(scope, scriptId);

    try {
        return Object.keys(localStorage).filter((key) => key.startsWith(start));
    } catch {
        return [];
    }
}

function draftAt(key: string): ScriptDraft | null {
    try {
        return JSON.parse(localStorage.getItem(key) ?? "null") as ScriptDraft | null;
    } catch {
        return null;
    }
}

/**
 * The text this viewer typed for the script in this tab, or else the newest of any tab of this browser; none when there
 * is none.
 */
export function draftFor(scope: HistoryScope, scriptId: string): ScriptDraft | null {
    const typedHere = draftAt(`${prefixOf(scope, scriptId)}${TAB_NAME}`);

    if (typedHere) return typedHere;

    const drafts = draftKeysOf(scope, scriptId)
        .map(draftAt)
        .filter((draft): draft is ScriptDraft => draft !== null);

    return drafts.sort((left, right) => right.at - left.at)[0] ?? null;
}

/**
 * Keeps the typed text for the script in this tab; gives whether the browser kept it.
 */
export function keepDraft(scope: HistoryScope, scriptId: string, text: string, base: string): boolean {
    try {
        const draft: ScriptDraft = { text, base, at: Date.now() };
        localStorage.setItem(`${prefixOf(scope, scriptId)}${TAB_NAME}`, JSON.stringify(draft));

        return true;
    } catch {
        return false;
    }
}

/**
 * Drops this viewer's texts kept for the script that hold what was saved; a different text stays.
 */
export function dropDrafts(scope: HistoryScope, scriptId: string, savedText: string): void {
    draftKeysOf(scope, scriptId)
        .filter((key) => draftAt(key)?.text === savedText)
        .forEach((key) => removeKey(key));
}

/**
 * Drops the text this tab kept for the script, as the text it was typed against is no longer the saved one.
 */
export function retireDraft(scope: HistoryScope, scriptId: string): void {
    removeKey(`${prefixOf(scope, scriptId)}${TAB_NAME}`);
}

function removeKey(key: string): void {
    try {
        localStorage.removeItem(key);
    } catch {
        return;
    }
}
