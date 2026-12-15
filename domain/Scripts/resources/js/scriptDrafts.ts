/**
 * The text of a script a writer typed and did not save, kept in this browser for each script and each tab, so it is
 * there again when the writer comes back.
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
    const known = sessionStorage.getItem(TAB_KEY);

    if (known) return known;

    const made = crypto.randomUUID();
    sessionStorage.setItem(TAB_KEY, made);

    return made;
}

function draftKeysOf(scriptId: string): string[] {
    const start = `${DRAFT_PREFIX}${scriptId}:`;

    return Object.keys(localStorage).filter((key) => key.startsWith(start));
}

function draftAt(key: string): ScriptDraft | null {
    try {
        return JSON.parse(localStorage.getItem(key) ?? "null") as ScriptDraft | null;
    } catch {
        return null;
    }
}

/**
 * The newest text typed for the script in any tab of this browser; none when there is none.
 */
export function newestDraft(scriptId: string): ScriptDraft | null {
    const drafts = draftKeysOf(scriptId)
        .map(draftAt)
        .filter((draft): draft is ScriptDraft => draft !== null);

    return drafts.sort((left, right) => right.at - left.at)[0] ?? null;
}

/**
 * Keeps the typed text for the script in this tab; gives whether the browser kept it.
 */
export function keepDraft(scriptId: string, text: string, base: string, name = ""): boolean {
    try {
        const draft: ScriptDraft = { text, base, at: Date.now(), name };
        localStorage.setItem(`${DRAFT_PREFIX}${scriptId}:${tabId()}`, JSON.stringify(draft));

        return true;
    } catch {
        return false;
    }
}

/**
 * Drops the texts kept for the script that hold what was saved; a tab's different text stays.
 */
export function dropDrafts(scriptId: string, savedText: string): void {
    draftKeysOf(scriptId)
        .filter((key) => draftAt(key)?.text === savedText)
        .forEach((key) => localStorage.removeItem(key));
}
