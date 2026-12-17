import { getCurrentScope, onScopeDispose, ref, type Ref } from "vue";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";

/**
 * What a copy has come to: not tried yet, done, or refused by the browser.
 */
export type CopyOutcome = "idle" | "copied" | "refused";

const REFUSED_NOTICE = translate("core.frontend.shared.use_copy.could_not_copy_try");

/**
 * How long a done copy says so before it reads as not tried again, in milliseconds.
 */
const COPIED_MILLISECONDS = 2000;

/**
 * Copies a text to the clipboard, also on a page served over plain http, where the text is copied as a selection.
 * `outcome` says when it worked, for two seconds, and when the browser refused, which also shows a notice. An answer that
 * comes after the part is gone is dropped.
 */
export function useCopy(): { outcome: Ref<CopyOutcome>; copy: (text: string) => Promise<void> } {
    const outcome = ref<CopyOutcome>("idle");
    let isGone = false;
    let resetTimer: number | undefined;

    if (getCurrentScope() !== undefined) {
        onScopeDispose(() => {
            isGone = true;
            window.clearTimeout(resetTimer);
        });
    }

    async function copy(text: string): Promise<void> {
        const result = await copiedOutcome(text);

        if (isGone) {
            return;
        }

        outcome.value = result;

        window.clearTimeout(resetTimer);
        resetTimer = window.setTimeout(() => (outcome.value = "idle"), COPIED_MILLISECONDS);

        if (result === "refused") {
            showToast(REFUSED_NOTICE, "danger");
        }
    }

    return { outcome, copy };
}

/** Whether the text reached the clipboard: through the clipboard where the browser offers one, else as a selection. */
async function copiedOutcome(text: string): Promise<CopyOutcome> {
    try {
        await navigator.clipboard.writeText(text);

        return "copied";
    } catch {
        return copyAsSelection(text) ? "copied" : "refused";
    }
}

/**
 * Copies the text by selecting it in a field nobody sees, the way a browser copies without a secure page; false where
 * the browser no longer copies a selection.
 */
function copyAsSelection(text: string): boolean {
    if (typeof document.execCommand !== "function") return false;

    const field = document.createElement("textarea");

    field.value = text;
    field.setAttribute("readonly", "");
    field.style.position = "fixed";
    field.style.opacity = "0";
    document.body.append(field);
    field.select();

    const isCopied = document.execCommand("copy");

    field.remove();

    return isCopied;
}
