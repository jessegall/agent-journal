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
    name?: string;
};

/**
 * What the drafts of a script not yet saved are kept under.
 */
export const NEW_SCRIPT = "new";

function tabId(): string {
    try {
        const known = sessionStorage.getItem(TAB_KEY);

        if (known) return known;

        const made = crypto.randomUUID();
        sessionStorage.setItem(TAB_KEY, made);

        return made;
    } catch {
        return "none";
    }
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
 * The newest text this viewer typed for the script in any tab of this browser; none when there is none.
 */
export function newestDraft(scope: HistoryScope, scriptId: string): ScriptDraft | null {
    const drafts = draftKeysOf(scope, scriptId)
        .map(draftAt)
        .filter((draft): draft is ScriptDraft => draft !== null);

    return drafts.sort((left, right) => right.at - left.at)[0] ?? null;
}

/**
 * Keeps the typed text for the script in this tab; gives whether the browser kept it.
 */
export function keepDraft(scope: HistoryScope, scriptId: string, text: string, base: string, name = ""): boolean {
    try {
        const draft: ScriptDraft = { text, base, at: Date.now(), name };
        localStorage.setItem(`${prefixOf(scope, scriptId)}${tabId()}`, JSON.stringify(draft));

        return true;
    } catch {
        return false;
    }
}

/**
 * Drops this viewer's texts kept for the script that hold what was saved under that name; a different text or a
 * differently named script stays.
 */
export function dropDrafts(scope: HistoryScope, scriptId: string, savedText: string, savedName = ""): void {
    draftKeysOf(scope, scriptId)
        .filter((key) => isSavedDraft(draftAt(key), savedText, savedName))
        .forEach((key) => removeKey(key));
}

/**
 * Drops the text this tab kept for the script, as the text it was typed against is no longer the saved one.
 */
export function retireDraft(scope: HistoryScope, scriptId: string): void {
    removeKey(`${prefixOf(scope, scriptId)}${tabId()}`);
}

function isSavedDraft(draft: ScriptDraft | null, savedText: string, savedName: string): boolean {
    return draft !== null && draft.text === savedText && (draft.name ?? "") === savedName;
}

function removeKey(key: string): void {
    try {
        localStorage.removeItem(key);
    } catch {
        return;
    }
}
