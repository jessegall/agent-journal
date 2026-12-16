import { getCurrentScope, onScopeDispose, ref, type Ref } from "vue";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";

/**
 * What a copy has come to: not tried yet, done, or refused by the browser.
 */
export type CopyOutcome = "idle" | "copied" | "refused";

const REFUSED_NOTICE = translate("core.frontend.shared.use_copy.could_not_copy_try");

/**
 * Copies a text to the clipboard, also on a page served over plain http, where the browser has no clipboard to write
 * to and the text is copied as a selection. `outcome` says when it worked and when the browser refused, a refusal also
 * shows a notice, and the same `copy` can be called again to try once more. An answer that comes after the part is
 * gone is dropped.
 */
export function useCopy(): { outcome: Ref<CopyOutcome>; copy: (text: string) => Promise<void> } {
    const outcome = ref<CopyOutcome>("idle");
    let isGone = false;

    if (getCurrentScope() !== undefined) {
        onScopeDispose(() => {
            isGone = true;
        });
    }

    async function copy(text: string): Promise<void> {
        const result = await copiedOutcome(text);

        if (isGone) {
            return;
        }

        outcome.value = result;

        if (result === "refused") {
            showToast(REFUSED_NOTICE);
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

/** Copies the text by selecting it in a field nobody sees, the way a browser copies without a secure page. */
function copyAsSelection(text: string): boolean {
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
