import { computed, onScopeDispose, watch, type ComputedRef, type Ref } from "vue";
import { useDialog } from "@shared/useDialog";
import { toolValues, type ToolDraft } from "./toolDraft";
import type { ToolReviewData } from "@generated/types/toolkits";

const REVIEW_DELAY = 250;

export type ToolReview = {
    review: ComputedRef<ToolReviewData | null>;
    isReady: ComputedRef<boolean>;
};

/**
 * What the server says of the new tool that is filled in, requested a moment after each change. The last review stays in
 * sight until the next one is there, and only one of the tool as it is now can make it ready.
 */
export function useToolReview(
    draft: Ref<ToolDraft | null>,
    received: () => ToolReviewData | undefined,
    valueName: string,
): ToolReview {
    const { reload } = useDialog();
    const requested = computed(() => (draft.value ? JSON.stringify(draft.value) : ""));
    const review = computed(() => received() ?? null);
    const isReady = computed(() => review.value?.isReady === true && review.value.requested === requested.value);
    let timer: ReturnType<typeof setTimeout> | undefined;

    watch(requested, requestSoon, { immediate: true });
    onScopeDispose(() => clearTimeout(timer));

    function requestSoon(): void {
        clearTimeout(timer);

        if (requested.value !== "") timer = setTimeout(request, REVIEW_DELAY);
    }

    function request(): void {
        if (!draft.value) return;

        const { name, step, commands } = draft.value;
        const tool = { name, step, commands, arguments: toolValues(draft.value).tool.arguments };

        reload({ only: [valueName], data: { draft: requested.value, tool } });
    }

    return { review, isReady };
}
