import { currentProjectHeaders } from "@/composables/useProject";
import { useHttp } from "@inertiajs/vue3";
import { onScopeDispose } from "vue";
import type { DraftedRecordData, DraftQuestionsInput, DraftQuestionsData, DraftRepliesInput } from "@/generated/types/all";
import { preview, questions } from "@/routes/drafts";

export function useDraftRequests() {
    const asking = useHttp<DraftQuestionsInput, DraftQuestionsData>({ noun: "" });
    const drafting = useHttp<DraftRepliesInput, DraftedRecordData>({ noun: "", replies: [] });

    function cancel(): void {
        asking.cancel();
        drafting.cancel();
    }

    onScopeDispose(cancel);

    function readQuestions(noun: string): Promise<DraftQuestionsData> {
        return asking.transform(() => ({ noun })).post(questions().url, { headers: currentProjectHeaders() });
    }

    function draftFrom(noun: string, replies: string[]): Promise<DraftedRecordData> {
        return drafting.transform(() => ({ noun, replies })).post(preview().url, { headers: currentProjectHeaders() });
    }

    return { cancel, readQuestions, draftFrom };
}
