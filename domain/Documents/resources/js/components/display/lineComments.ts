import { router } from "@inertiajs/vue3";
import { reactive } from "vue";

/**
 * A comment being written on some lines of a revision, with the key its send carries so a retry is the same send.
 */
export type LineDraft = { text: string; key: string };

/**
 * What names the draft of these lines of this version of a record, so each revision and range has its own.
 */
export function lineDraftId(target: string, revision: string, from: number, to: number): string {
    return `${target}\u0000${revision}\u0000${from}-${to}`;
}

/**
 * An empty draft with a new key; the component that shows the draft keeps it.
 */
export function newLineDraft(): LineDraft {
    return reactive<LineDraft>({ text: "", key: crypto.randomUUID() });
}

/**
 * Sends the draft as a comment on these lines of one version of a record to the address that saves comments, under
 * the draft's key, so a retry is the same send. The caller forgets the draft in onSent; a failed send keeps it.
 */
export function sendLineComment(
    address: string,
    target: string,
    version: string,
    from: number,
    to: number,
    draft: LineDraft,
    // only names the props the answer reloads: the comment's own window, so the others keep what they show.
    outcome: { only: string[]; onSent: () => void; onFailed: () => void },
): void {
    if (draft.text.trim() === "") {
        return;
    }

    const failed = (): false => {
        outcome.onFailed();

        return false;
    };

    router.post(
        address,
        {
            target,
            body: draft.text,
            submission_key: draft.key,
            version,
            first_line: from,
            last_line: to,
        },
        {
            only: outcome.only,
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => outcome.onSent(),
            onError: () => outcome.onFailed(),
            onNetworkError: failed,
            onHttpException: failed,
        },
    );
}
