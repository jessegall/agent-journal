import { computed, onBeforeUnmount, ref } from "vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { createChangeQueue, TYPING_PAUSE, useSaveStatus, type SaveStatus } from "@shared/savedChange";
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
    const hasFailed = ref(false);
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
            show: follow,
            take,
            refuse: (reason) => (refusals.value = { form: reason }),
        });
    }

    /** Moves the draft to another chat, after what was still being saved. */
    function moveTo(home: string): void {
        if (home === draft().place) return;

        send({
            request: () => ({ href: draft().moveHref, data: { place: home }, only: RELOADED_PROPS }),
            show,
            take: () => true,
            refuse: (reason) => (refusals.value = { form: reason }),
        });
    }

    function take(): boolean {
        sent.value = {};
        refusals.value = {};
        hasFailed.value = false;

        return true;
    }

    /** Follows the save; one that ended without being saved leaves its values in their fields, to correct or send again. */
    function follow(next: SaveStatus): void {
        show(next);

        if (next !== "idle") return;

        typed.value = joined(sent.value, typed.value);
        sent.value = {};
        hasFailed.value = true;
    }

    /** Whether a change of this field is on its way to the server. */
    function isSaving(name: keyof DraftChange): boolean {
        return name in sent.value;
    }

    onBeforeUnmount(save);

    return { fields, status, isUnsaved, hasFailed, refusals, isSaving, change, type, save, moveTo };
}
