<script setup lang="ts">
/**
 * A script beside the scripts list, as an editor: its working copy, kept and checked as it is typed, the revision it
 * saves, and beside it the panel the page opened, whose tab and component any domain adds.
 */
import { router } from "@inertiajs/vue3";
import { autocompletion } from "@codemirror/autocomplete";
import { EditorSelection, EditorState } from "@codemirror/state";
import { EditorView, keymap } from "@codemirror/view";
import { syntaxHighlighting } from "@codemirror/language";
import { basicSetup } from "codemirror";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { update } from "@generated/routes/scripts";
import { store as storeRevision } from "@generated/routes/scripts/revisions";
import { pageComponent } from "@layouts/pageComponents";
import type { ScriptCompilationPage } from "@generated/types/scripts";
import { scriptColors, scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../../scriptLanguage";

defineOptions({ inheritAttrs: false });
const props =
    defineProps<
        Pick<
            Required<ScriptCompilationPage>,
            "reader" | "vocabulary" | "script" | "compilation" | "revisionNumber" | "panels"
        >
    >();

/** How long the editor waits after the last key before it keeps and checks the working copy. */
const KEEP_AFTER_MS = 600;

const host = ref<HTMLElement | null>(null);
const cursor = ref({ line: 1, column: 1 });
const isSaving = ref(false);
let view: EditorView | null = null;
let keepTimer: ReturnType<typeof setTimeout> | null = null;

const problemCount = computed(() => props.compilation.problems.length);
const problemLine = computed(() => {
    if (problemCount.value === 0) return "No problems";
    if (problemCount.value === 1) return "1 problem";

    return `${problemCount.value} problems`;
});
const isChanged = computed(() => workingText() !== props.script.source);
const savedLine = computed(() =>
    props.revisionNumber === 0 ? "No revision saved yet" : `Revision ${props.revisionNumber} saved`,
);

function vocabularyOf(): ScriptVocabulary {
    return {
        keywords: props.vocabulary.keywords,
        members: {},
        commands: [],
        hooks: Object.fromEntries(props.vocabulary.hooks.map((hook) => [hook, []])),
    };
}

// The text the server has, as the editor last sent or took it; anything else in the editor is typed since.
let keptText = workingText();
// A text someone else wrote while this editor held typing that was not kept yet.
const offeredText = ref<string | null>(null);

function workingText(): string {
    return props.script.workingCopy ?? props.script.source;
}

function takeOver(text: string): void {
    if (view === null) return;

    keptText = text;
    offeredText.value = null;
    view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: text } });
}

// An agent that changes the working copy shows in the open editor at once, unless something was typed since.
watch(workingText, (text) => {
    if (view === null || text === keptText) return;

    if (view.state.doc.toString() === keptText) return takeOver(text);

    offeredText.value = text;
});

/** Keeps the working copy on the server, which checks it and sends back the check. */
function keep(): void {
    if (view === null) return;

    keptText = view.state.doc.toString();

    router.post(
        update.url(props.script.id),
        { workingCopy: keptText },
        { preserveScroll: true, preserveState: true, only: ["compilation", "script"] },
    );
}

function keepSoon(): void {
    if (keepTimer !== null) clearTimeout(keepTimer);
    keepTimer = setTimeout(keep, KEEP_AFTER_MS);
}

/** Saves the working copy as the next revision, which becomes the script that runs. */
function save(): boolean {
    if (problemCount.value > 0) return true;

    isSaving.value = true;
    router.post(
        storeRevision.url(props.script.id),
        {},
        { preserveScroll: true, preserveState: true, onFinish: () => (isSaving.value = false) },
    );

    return true;
}

function goToLine(line: number): void {
    if (view === null || line < 1 || line > view.state.doc.lines) return;

    const position = view.state.doc.line(line).from;
    view.dispatch({ selection: EditorSelection.cursor(position), scrollIntoView: true });
    view.focus();
}

onMounted(() => {
    const vocabulary = vocabularyOf();
    const state = EditorState.create({
        doc: keptText,
        extensions: [
            basicSetup,
            scriptHighlighting(vocabulary),
            syntaxHighlighting(scriptColors),
            autocompletion({ override: [scriptCompletion(vocabulary)] }),
            keymap.of([{ key: "Mod-s", run: save }]),
            EditorView.updateListener.of((change) => {
                const head = change.state.selection.main.head;
                const line = change.state.doc.lineAt(head);
                cursor.value = { line: line.number, column: head - line.from + 1 };

                if (change.docChanged && change.state.doc.toString() !== keptText) keepSoon();
            }),
        ],
    });

    view = new EditorView({ state, parent: host.value! });
});

onBeforeUnmount(() => {
    if (keepTimer !== null) clearTimeout(keepTimer);
    view?.destroy();
});
</script>

<template>
    <RecordReader :reader="reader" fills>
        <div class="flex min-h-0 flex-1 flex-col" data-script-editor>
            <header class="flex items-start justify-between gap-4 border-b border-line px-4 py-3">
                <div class="flex flex-col">
                    <p class="text-small text-text-2" data-script-status>
                        {{ savedLine }}<template v-if="isChanged"> · working copy changed, kept as you type</template>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="text-small"
                        :class="problemCount === 0 ? 'text-tone-good' : 'text-danger'"
                        data-script-problem-count
                    >
                        {{ problemLine }}
                    </span>
                    <Button
                        variant="primary"
                        size="small"
                        :pending="isSaving"
                        :disabled="problemCount > 0"
                        data-script-save
                        @click="save"
                    >
                        Save revision {{ revisionNumber + 1 }}
                    </Button>
                </div>
            </header>
            <div class="flex min-h-0 flex-1">
                <div class="flex min-w-0 flex-1 flex-col p-3">
                    <template v-if="offeredText !== null">
                        <div
                            class="mb-2 flex items-center gap-3 text-small text-text-2"
                            role="status"
                            data-script-offered
                        >
                            <span class="min-w-0 flex-1">This script was changed while you were typing.</span>
                            <Button
                                variant="bordered"
                                size="small"
                                data-script-take-over
                                @click="takeOver(offeredText)"
                            >
                                Take that version
                            </Button>
                        </div>
                    </template>
                    <div
                        ref="host"
                        class="script-source min-h-0 flex-1 overflow-hidden rounded-t-lg border border-line font-mono text-small"
                    />
                    <div
                        class="flex justify-between gap-3 whitespace-nowrap rounded-b-lg border border-t-0 border-line px-3 py-1.5 text-small text-text-3"
                    >
                        <span data-script-cursor>Ln {{ cursor.line }}, Col {{ cursor.column }}</span>
                        <span class="min-w-0 truncate">Ctrl Space completes · Checks as you type</span>
                    </div>
                </div>
                <aside class="flex min-h-0 w-96 shrink-0 flex-col border-l border-line">
                    <div class="px-4">
                        <Tabs
                            :model-value="panels.openKey"
                            :tabs="panels.panels"
                            :has-panels="false"
                            keeps-page-state
                            label="Script panels"
                        />
                    </div>
                    <component
                        :is="pageComponent(panels.component)"
                        v-bind="{ ...$attrs, script, compilation }"
                        @line="goToLine"
                    />
                </aside>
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
