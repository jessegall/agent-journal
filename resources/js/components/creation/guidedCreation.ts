import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import type { DraftedRecordData } from "@/generated/types/all";

/**
 * What a guided creation was opened for: the noun it drafts, and what to do with the fields it drafted, such as filling
 * the plain form under a DraftedBanner. The shell's dialog host shows the dialog while one is asked for.
 */
export type GuidedRequest = {
    noun: string;
    onDraft: (draft: DraftedRecordData) => void;
};

const request = ref<GuidedRequest | null>(null);

/**
 * The guided creation now asked for, shared by the control that asks and the dialog host that shows it.
 */
export function useGuidedCreation() {
    return {
        request,
        ask: (requested: GuidedRequest) => {
            request.value = requested;
        },
        end: () => {
            request.value = null;
        },
    };
}

/**
 * Has an agent ask a few questions and draft a record, then opens the record's own page with what it drafted, such as
 * a new sequence's editor.
 */
export function draftOnPage(noun: string, href: string): void {
    request.value = { noun, onDraft: (draft) => router.get(href, { ...draft.fields, draftedBy: draft.agent }) };
}

/** What a page needs of its creation dialog: to open it, and to have an agent draft the record into it. */
export type CreationDialogHandle = { open: () => void; startGuided: () => void };
