import { computed, onBeforeUnmount, ref } from "vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { createChangeQueue, TYPING_PAUSE, useSaveStatus } from "@shared/savedChange";
import { fieldsOf, joined, merged, type DraftChange } from "./draftFields";

const RELOADED_PROPS = ["draft", "results", "errors"];

/**
 * Saves a draft by itself: each change goes to the server with only its own fields, one after the other, so what
 * somebody else fills in meanwhile stays and shows here as well. What was not saved yet shows over what the server knows.
 */
export function useDraftChanges(draft: () => AutomationDraftData) {
    const { status, show } = useSaveStatus();
    const send = createChangeQueue();
    const typed = ref<DraftChange>({});
    const sent = ref<DraftChange>({});
    const refusals = ref<Record<string, string>>({});
    let isQueued = false;
    let timer: ReturnType<typeof setTimeout> | undefined;

    const fields = computed(() => merged(merged(fieldsOf(draft()), sent.value), typed.value));

    /** Whether something is still to be saved. */
    const isUnsaved = computed(() => Object.keys(typed.value).length + Object.keys(sent.value).length > 0);

    /** Saves a change at once, such as a choice. */
    function change(changed: DraftChange): void {
        typed.value = joined(typed.value, changed);
        save();
    }

    /** Saves words once their writer rests. */
    function type(changed: DraftChange): void {
        typed.value = joined(typed.value, changed);
        show("saving");
        clearTimeout(timer);
        timer = setTimeout(save, TYPING_PAUSE);
    }

    function save(): void {
        clearTimeout(timer);

        if (isQueued || Object.keys(typed.value).length === 0) return;

        isQueued = true;

        send({
            request: () => {
                isQueued = false;
                sent.value = typed.value;
                typed.value = {};

                return { href: draft().changeHref, data: { fields: sent.value }, only: RELOADED_PROPS };
            },
            show,
            take: () => {
                sent.value = {};
                refusals.value = {};

                return true;
            },
            refuse: refuse,
        });
    }

    /** Keeps what was refused in its field, for who wrote it to correct. */
    function refuse(reason: string): void {
        refusals.value = { form: reason };
        typed.value = joined(sent.value, typed.value);
        sent.value = {};
    }

    onBeforeUnmount(save);

    return { fields, status, isUnsaved, refusals, change, type, save };
}
