import { getCurrentScope, onScopeDispose, ref, type Ref } from "vue";
import { showToast } from "@shared/toasts";

/**
 * What a copy has come to: not tried yet, done, or refused by the browser.
 */
export type CopyOutcome = "idle" | "copied" | "refused";

const REFUSED_NOTICE = "Could not copy. Try again.";

/**
 * Copies a text to the clipboard. `outcome` says when it worked and when the browser refused, a refusal also shows a
 * notice, and the same `copy` can be called again to try once more. An answer that comes after the part is gone is
 * dropped.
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
        let result: CopyOutcome = "copied";

        try {
            await navigator.clipboard.writeText(text);
        } catch {
            result = "refused";
        }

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
