import { ref, type Ref } from "vue";

/**
 * How the last copy went: none tried yet, copied to the clipboard, or refused by the browser.
 */
export type CopyResult = "none" | "copied" | "refused";

/**
 * Copies text to the clipboard and keeps how the last copy went, so each caller shows its own words for it.
 */
export function useCopy(): { result: Ref<CopyResult>; copy: (text: string) => Promise<CopyResult> } {
    const result = ref<CopyResult>("none");

    async function copy(text: string): Promise<CopyResult> {
        try {
            await navigator.clipboard.writeText(text);
            result.value = "copied";
        } catch {
            result.value = "refused";
        }

        return result.value;
    }

    return { result, copy };
}
