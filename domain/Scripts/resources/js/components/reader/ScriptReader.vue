<script setup lang="ts">
/**
 * A script beside the scripts list: its reader, and the editor of its source, which highlights and completes the
 * language and saves through the server's checker, a refusal showing under the editor.
 */
import { useForm } from "@inertiajs/vue3";
import { autocompletion } from "@codemirror/autocomplete";
import { EditorState } from "@codemirror/state";
import { EditorView, keymap } from "@codemirror/view";
import { basicSetup } from "codemirror";
import { onBeforeUnmount, onMounted, ref } from "vue";
import Button from "@components/button/Button.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { update } from "@generated/routes/scripts";
import type { ScriptShowPage } from "@generated/types/scripts";
import { scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../../scriptLanguage";

const props = defineProps<Pick<Required<ScriptShowPage>, "reader" | "vocabulary" | "script">>();

const host = ref<HTMLElement | null>(null);
const form = useForm({ source: "" });
let view: EditorView | null = null;

function vocabularyOf(): ScriptVocabulary {
    return {
        keywords: props.vocabulary.keywords,
        members: {},
        commands: [],
        hooks: Object.fromEntries(props.vocabulary.hooks.map((hook) => [hook, []])),
    };
}

function save(): boolean {
    if (view === null) return false;

    form.source = view.state.doc.toString();
    form.post(update.url(props.script.id), { preserveScroll: true });

    return true;
}

onMounted(() => {
    const vocabulary = vocabularyOf();
    const state = EditorState.create({
        doc: props.script.source,
        extensions: [
            basicSetup,
            scriptHighlighting(vocabulary),
            autocompletion({ override: [scriptCompletion(vocabulary)] }),
            keymap.of([{ key: "Mod-s", run: save }]),
        ],
    });

    view = new EditorView({ state, parent: host.value! });
});

onBeforeUnmount(() => view?.destroy());
</script>

<template>
    <RecordReader :reader="reader">
        <div class="flex flex-col gap-2" data-script-editor>
            <div ref="host" class="script-source overflow-hidden rounded-lg border border-line font-mono text-small" />
            <template v-if="form.errors.source">
                <p role="alert" class="text-small text-danger" data-script-refusal>{{ form.errors.source }}</p>
            </template>
            <div>
                <Button variant="primary" size="small" :pending="form.processing" data-script-save @click="save"
                    >Save</Button
                >
            </div>
        </div>
    </RecordReader>
</template>

<style scoped>
.script-source :deep(.cm-editor) {
    height: 100%;
    background: var(--color-bg);
    color: var(--color-text);
    font-size: 13px;
}
.script-source :deep(.cm-scroller) {
    font-family: var(--font-mono);
    line-height: 20px;
}
.script-source :deep(.cm-content) {
    padding-block: 10px;
}
.script-source :deep(.cm-line) {
    padding-inline: 12px;
}
.script-source :deep(.cm-gutters) {
    min-width: 46px;
    background: var(--color-bg-2);
    color: var(--color-text-3);
    border-right: 1px solid var(--color-line);
}
.script-source :deep(.cm-activeLine),
.script-source :deep(.cm-activeLineGutter) {
    background: var(--color-hover);
}
.script-source :deep(.cm-cursor) {
    border-left-color: var(--color-text);
}
.script-source :deep(.cm-tooltip) {
    color: var(--color-text);
    background: var(--color-bg);
    border: 1px solid var(--color-border-2);
    border-radius: 8px;
    box-shadow: var(--shadow-pop);
}
.script-source :deep(.cm-tooltip-autocomplete ul) {
    min-width: 15rem;
    font-family: var(--font-mono);
}
.script-source :deep(.cm-tooltip-autocomplete li) {
    padding: 3px 8px;
}
.script-source :deep(.cm-tooltip-autocomplete li[aria-selected="true"]) {
    color: var(--color-text);
    background: var(--color-sel);
}
.script-source :deep(.cm-completionDetail) {
    color: var(--color-text-3);
    font-style: normal;
}
.script-source :deep(.cm-completionInfo) {
    width: 14rem;
    padding: 10px 12px;
    font-family: var(--font-sans);
}
.script-source :deep(.cm-completionSection) {
    padding: 5px 8px 2px;
    color: var(--color-text-3);
    font-family: var(--font-sans);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
</style>
