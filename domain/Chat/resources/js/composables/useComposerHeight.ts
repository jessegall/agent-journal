import type { Ref } from "vue";
import { nextTick, watch } from "vue";

/**
 * Sizes the composer's text area as the design draws it: one line at rest, growing with the text to at most sixteen
 * lines, then it scrolls.
 */
const restingLineCount = 1;
const lineCountLimit = 16;

export function useComposerHeight(textarea: Readonly<Ref<HTMLTextAreaElement | null>>, text: Ref<string>): void {
    async function fit(): Promise<void> {
        await nextTick();
        const element = textarea.value;

        if (element === null) {
            return;
        }

        const style = getComputedStyle(element);
        const lineHeight = parseFloat(style.lineHeight);
        const padding = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
        element.style.height = "auto";
        // An empty area measures its placeholder, which may wrap while the column is still being laid out.
        const textLineCount = text.value === "" ? restingLineCount : Math.round((element.scrollHeight - padding) / lineHeight);
        const lineCount = Math.min(Math.max(textLineCount, restingLineCount), lineCountLimit);
        element.style.height = `${lineCount * lineHeight + padding}px`;
    }

    watch(text, fit, { immediate: true });
}
