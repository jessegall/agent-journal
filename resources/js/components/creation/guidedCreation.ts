import { router } from "@inertiajs/vue3";
import { ref, type Ref } from "vue";
import type { PageAction } from "@/components/library/listPage";
import type { DraftedRecordData } from "@/types/generated";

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
        ask: (asked: GuidedRequest) => {
            request.value = asked;
        },
        end: () => {
            request.value = null;
        },
    };
}

/**
 * The two ways a list's New action offers when an agent can draft the record: write it on its page, or have an agent
 * ask a few questions and open the page with what it drafted.
 */
export function creationOptions(noun: string, href: string, plainWay: string, guidedWay: string): PageAction[] {
    const onDraft = (draft: DraftedRecordData) => router.get(href, { ...draft.fields, draftedBy: draft.agent });

    return [
        { label: plainWay, href },
        { label: guidedWay, run: () => (request.value = { noun, onDraft }) },
    ];
}

/** What a page's New action needs of its creation dialog: to open it, and to have an agent draft the record into it. */
export type CreationDialogHandle = { open: () => void; startGuided: () => void };

/**
 * A page's New action that opens its creation dialog, with the ways to write the record yourself or with an agent
 * behind a caret when an agent can draft it.
 */
export function creationDialogAction(
    label: string,
    dialog: Ref<CreationDialogHandle | null>,
    ways?: { plain: string; guided: string },
): PageAction {
    const open = () => dialog.value?.open();
    const options = ways
        ? [
            { label: ways.plain, run: open },
            { label: ways.guided, run: () => dialog.value?.startGuided() },
        ]
        : undefined;

    return { label, run: open, options };
}
