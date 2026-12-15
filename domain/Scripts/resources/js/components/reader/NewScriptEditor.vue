<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { autocompletion } from "@codemirror/autocomplete";
import { EditorState } from "@codemirror/state";
import { EditorView } from "@codemirror/view";
import { syntaxHighlighting } from "@codemirror/language";
import { basicSetup } from "codemirror";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Field from "@components/form/Field.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { dropDrafts, keepDraft, newestDraft, NEW_SCRIPT } from "../../scriptDrafts";
import { scriptMarks, showProblems } from "../../scriptMarks";
import { scriptColors, scriptCompletion, scriptHighlighting } from "../../scriptLanguage";
import type { ScriptCompilationData, ScriptNewPage } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * A new script in the editor: its name and text, kept in this browser until Save creates it and opens it.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<Required<ScriptNewPage>, "vocabulary" | "createHref" | "compileHref">>();

defineOptions({
    inheritAttrs: false,
});

const COMPILE_AFTER_MS = 600;
const DRAFT = newestDraft(NEW_SCRIPT);

// ----------[ State ]----------

const host = ref<HTMLElement | null>(null);
const name = ref(DRAFT?.name ?? "");
const text = ref(DRAFT?.text ?? "");
const checked = ref<ScriptCompilationData | null>(null);
const isSaving = ref(false);
let view: EditorView | null = null;
let compileTimer: ReturnType<typeof setTimeout> | null = null;

// ----------[ Computed ]----------

const problems = computed(() => checked.value?.problems ?? []);
const isReady = computed(() => name.value.trim() !== "" && text.value.trim() !== "" && problems.value.length === 0);

// ----------[ Watchers ]----------

watch(name, keep);
watch(problems, (found) => view?.dispatch({ effects: showProblems.of(found) }));

// ----------[ Lifecycle ]----------

onMounted(() => {
    const state = EditorState.create({
        doc: text.value,
        extensions: [
            basicSetup,
            scriptHighlighting(props.vocabulary),
            scriptMarks,
            syntaxHighlighting(scriptColors),
            autocompletion({ override: [scriptCompletion(props.vocabulary)], icons: false }),
            EditorView.updateListener.of((change) => {
                if (!change.docChanged) return;

                text.value = change.state.doc.toString();
                keep();
                compileSoon();
            }),
        ],
    });

    view = new EditorView({ state, parent: host.value! });
});

onBeforeUnmount(() => {
    if (compileTimer !== null) clearTimeout(compileTimer);
    view?.destroy();
});

// ----------[ Methods ]----------

function keep(): void {
    keepDraft(NEW_SCRIPT, text.value, "", name.value);
}

function compileSoon(): void {
    if (compileTimer !== null) clearTimeout(compileTimer);
    compileTimer = setTimeout(compile, COMPILE_AFTER_MS);
}

function compile(): void {
    router.post(
        props.compileHref,
        { text: text.value },
        {
            only: [],
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => (checked.value = page.flash.scriptCompilation as ScriptCompilationData),
        },
    );
}

function save(): void {
    if (!isReady.value || isSaving.value) return;

    isSaving.value = true;
    router.post(
        props.createHref,
        { name: name.value, source: text.value },
        {
            onSuccess: () => dropDrafts(NEW_SCRIPT, text.value),
            onFinish: () => (isSaving.value = false),
        },
    );
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-new-script>
        <header class="flex items-end gap-3 border-b border-line px-4 py-3">
            <Field
                v-model="name"
                :label="translate('scripts.frontend.new_script.name')"
                :placeholder="translate('scripts.frontend.new_script.name_placeholder')"
                size="sm"
                inline
            />
            <PrimaryButton :pending="isSaving" :disabled="!isReady" data-new-script-save @click="save">
                {{ translate("scripts.frontend.reader.save") }}
            </PrimaryButton>
        </header>
        <div ref="host" class="script-source min-h-0 flex-1 overflow-auto" />
    </section>
</template>
