import { useForm } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import { update } from "@generated/routes/scripts";
import type { ScriptCompilationPage } from "@generated/types/scripts";
import { useHistoryScope } from "@shared/scopedHistoryKey";
import { dropDrafts, keepDraft, retireDraft, type StartingCopy } from "../scriptDrafts";
import type { ChangedLines, ScriptEditor } from "./useScriptEditor";

type TakenText = ChangedLines & { textBefore: string; baseBefore: string };

/**
 * What was typed in the editor against the saved script: kept in this browser until it is saved, and beside it what
 * someone else saved in the meantime, taken over at once when nothing was typed and offered when something was.
 */
export function useScriptWorkingCopy(
    script: () => ScriptCompilationPage["script"],
    start: StartingCopy,
    editor: ScriptEditor,
) {
    const viewerScope = useHistoryScope();
    const isSaving = ref(false);
    const isKeptHere = ref(true);
    const offeredText = ref<string | null>(null);
    const taken = ref<TakenText | null>(null);
    const isChanged = computed(() => editor.text.value !== script().source);
    let base = start.base;
    let keptText = start.text;

    watch(
        () => script().source,
        (source) => {
            if (isSaving.value || source === base) return;

            if (editor.text.value === base) return takeOver(source);

            offeredText.value = source;
        },
    );

    onMounted(() => {
        if (base !== script().source) offeredText.value = script().source;
    });

    /**
     * Keeps what the user typed, and says whether it was new.
     */
    function keepTyped(): boolean {
        if (editor.text.value === keptText) return false;

        taken.value = null;
        keep();

        return true;
    }

    function keep(): void {
        keptText = editor.text.value;
        isKeptHere.value = keepDraft(viewerScope.value, script().id, keptText, base);
    }

    function takeOver(text: string): void {
        const textBefore = editor.text.value;
        const baseBefore = base;

        keptText = text;
        base = text;
        offeredText.value = null;
        retireDraft(viewerScope.value, script().id);

        const lines = editor.replaceText(text);
        editor.markChanged(lines);

        if (lines !== null) taken.value = { textBefore, baseBefore, ...lines };
    }

    function undoTaken(): void {
        if (taken.value === null) return;

        const { textBefore, baseBefore } = taken.value;

        base = baseBefore;
        editor.replaceText(textBefore);
        taken.value = null;
        offeredText.value = script().source === baseBefore ? null : script().source;
        keep();
    }

    function save(onSaved: () => void): void {
        const source = editor.text.value;
        const scriptId = script().id;
        const sentBase = base;

        isSaving.value = true;
        useForm({ source, baseSource: sentBase }).post(update.url(scriptId), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                dropDrafts(viewerScope.value, scriptId, source);

                if (script().id !== scriptId) return;

                onSaved();
                acceptSaved(source);
            },
            onError: () => {
                if (script().source !== sentBase) offeredText.value = script().source;
            },
            onFinish: () => (isSaving.value = false),
        });
    }

    function acceptSaved(savedText: string): void {
        base = script().source;
        offeredText.value = null;

        if (editor.text.value !== savedText) return keep();

        keptText = base;
        editor.replaceText(base);
    }

    return { isSaving, isKeptHere, isChanged, offeredText, taken, keepTyped, keep, takeOver, undoTaken, save };
}
