<script setup lang="ts">
/**
 * A script beside the scripts list, as an editor: its working copy, kept and checked as it is typed, the Save that
 * makes it run, and beside it the panel the page opened, whose tab and component any domain adds.
 */
import { router } from "@inertiajs/vue3";
import { autocompletion } from "@codemirror/autocomplete";
import { EditorSelection, EditorState } from "@codemirror/state";
import { EditorView } from "@codemirror/view";
import { syntaxHighlighting } from "@codemirror/language";
import { basicSetup } from "codemirror";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import ViewMenu from "@components/menu/ViewMenu.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { update } from "@generated/routes/scripts";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import { useStoredChoice } from "@shared/useStoredChoice";
import type { ScriptCompilationPage } from "@generated/types/scripts";
import { scriptColorSchemes } from "../../scriptColorSchemes";
import { scriptKeys } from "../../scriptKeys";
import { differenceOf, scriptMarks, showChangedLines, showProblems } from "../../scriptMarks";
import { scriptColors, scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../../scriptLanguage";

defineOptions({ inheritAttrs: false });
const props = defineProps<
    Pick<Required<ScriptCompilationPage>, "reader" | "vocabulary" | "script" | "compilation" | "panel"> & {
        back?: { href: string; label: string };
    }
>();

/** How long the editor waits after the last key before it keeps and checks the working copy. */
const KEEP_AFTER_MS = 600;
const EXAMPLE = `ON StopRequested
  IF NOT hook.stop.closingWords
    YIELD "Say in one line what you did."
  END
END
`;

const host = ref<HTMLElement | null>(null);
const cursor = ref({ line: 1, column: 1 });
const isSaving = ref(false);
// The editor's share of the width; the panel takes the rest.
const share = ref(0.64);
const isEmpty = ref(workingText() === "");
let view: EditorView | null = null;
let keepTimer: ReturnType<typeof setTimeout> | null = null;

const problemCount = computed(() => props.compilation.problems.length);
const isChanged = computed(() => workingText() !== props.script.source);
// What the header says beside Save: first what keeps it from being saved, else whether it is.
const status = computed(() => {
    if (problemCount.value > 0) {
        return { text: problemCount.value === 1 ? "1 problem" : `${problemCount.value} problems`, look: "text-danger" };
    }

    if (isChanged.value) return { text: "Not saved yet", look: "text-text-3" };

    return { text: "Saved", look: "text-tone-good" };
});

const schemeKey = useStoredChoice(
    "script-color-scheme",
    scriptColorSchemes.map((scheme) => scheme.key),
);
const scheme = computed(() => scriptColorSchemes.find((candidate) => candidate.key === schemeKey.value));
// The flow stands beside the editor or large in its place, as the viewer left it in this browser.
const flowPosition = useStoredChoice("script-flow-position", ["beside", "large"]);
const isFlowLarge = computed(() => props.panel.openKey === "flow" && flowPosition.value === "large");
const viewOptions = computed(() => [{ label: "Colours", choices: scriptColorSchemes, chosen: schemeKey.value }]);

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
// The change someone else made that the editor just took over, to be undone until the viewer types.
const taken = ref<{ textBefore: string; from: number; to: number } | null>(null);
const takenLines = computed(() => {
    if (taken.value === null) return "";

    const { from, to } = taken.value;

    return from === to ? `Line ${from} was just changed.` : `Lines ${from} to ${to} were just changed.`;
});

function workingText(): string {
    return props.script.workingCopy ?? props.script.source;
}

/** Puts the text in the editor, where only what differs changes, and gives that part's first and last line. */
function replaceText(text: string): { from: number; to: number } | null {
    if (view === null) return null;

    const change = differenceOf(view.state.doc.toString(), text);
    view.dispatch({ changes: change });
    const changedEnd = change.from + change.insert.length;

    return { from: view.state.doc.lineAt(change.from).number, to: view.state.doc.lineAt(changedEnd).number };
}

function takeOver(text: string): void {
    if (view === null) return;

    const textBefore = view.state.doc.toString();
    keptText = text;
    offeredText.value = null;
    const lines = replaceText(text);
    view.dispatch({ effects: showChangedLines.of(lines) });
    if (lines !== null) taken.value = { textBefore, ...lines };
}

/** Puts back the text from before someone else's change, and keeps it. */
function undoTaken(): void {
    if (taken.value === null) return;

    replaceText(taken.value.textBefore);
    taken.value = null;
    keep();
}

// An agent that changes the working copy shows in the open editor at once, unless something was typed since.
watch(workingText, (text) => {
    if (view === null || text === keptText) return;

    if (view.state.doc.toString() === keptText) return takeOver(text);

    offeredText.value = text;
});

/** Keeps the typed text on the server, which checks it and sends back the check. */
function keep(onSuccess?: () => void): void {
    if (view === null) return;

    if (keepTimer !== null) clearTimeout(keepTimer);
    keepTimer = null;
    keptText = view.state.doc.toString();

    router.post(
        update.url(props.script.id),
        { workingCopy: keptText },
        { preserveScroll: true, preserveState: true, only: ["compilation", "script"], onSuccess },
    );
}

function keepSoon(): void {
    if (keepTimer !== null) clearTimeout(keepTimer);
    keepTimer = setTimeout(() => keep(), KEEP_AFTER_MS);
}

/** Saves the script, which makes it the one that runs; what was typed just before is kept first. */
function save(): boolean {
    if (keepTimer !== null) {
        keep(store);

        return true;
    }

    store();

    return true;
}

function store(): void {
    if (problemCount.value > 0 || !isChanged.value || isEmpty.value) return;

    isSaving.value = true;
    router.post(
        update.url(props.script.id),
        { source: workingText() },
        { preserveScroll: true, preserveState: true, onFinish: () => (isSaving.value = false) },
    );
}

/** Goes to the line in the editor, which comes back beside a flow that was shown large. */
async function goToLine(line: number): Promise<void> {
    if (view === null || line < 1 || line > view.state.doc.lines) return;

    if (isFlowLarge.value) {
        flowPosition.value = "beside";
        await nextTick();
    }

    const position = view.state.doc.line(line).from;
    view.dispatch({ selection: EditorSelection.cursor(position), scrollIntoView: true });
    view.focus();
}

function markProblems(): void {
    view?.dispatch({ effects: showProblems.of(props.compilation.problems) });
}

watch(() => props.compilation.problems, markProblems);

/** Fills the empty editor with a small script that works, to change from there. */
function writeExample(): void {
    view?.dispatch({ changes: { from: 0, insert: EXAMPLE } });
    view?.focus();
}

onMounted(() => {
    const vocabulary = vocabularyOf();
    const state = EditorState.create({
        doc: keptText,
        extensions: [
            basicSetup,
            scriptHighlighting(vocabulary),
            scriptMarks,
            syntaxHighlighting(scriptColors),
            autocompletion({ override: [scriptCompletion(vocabulary)], icons: false }),
            scriptKeys(save),
            EditorView.updateListener.of((change) => {
                const head = change.state.selection.main.head;
                const line = change.state.doc.lineAt(head);
                cursor.value = { line: line.number, column: head - line.from + 1 };

                isEmpty.value = change.state.doc.length === 0;

                if (change.docChanged && change.state.doc.toString() !== keptText) {
                    taken.value = null;
                    keepSoon();
                }
            }),
        ],
    });

    view = new EditorView({ state, parent: host.value! });
    markProblems();
});

onBeforeUnmount(() => {
    if (keepTimer !== null) clearTimeout(keepTimer);
    view?.destroy();
});
</script>

<template>
    <RecordReader :reader="reader" :back="back" fills>
        <template #actions>
            <ViewMenu
                icon="scheme"
                label="Colours of the editor"
                :options="viewOptions"
                @choose="(_, key) => (schemeKey = key)"
            />
            <span
                class="inline-flex items-center gap-1.5 text-small"
                :class="status.look"
                role="status"
                data-script-status
            >
                <span class="size-1.75 rounded-full bg-current" aria-hidden="true" />
                {{ status.text }}
            </span>
            <Button
                variant="primary"
                :pending="isSaving"
                :disabled="problemCount > 0 || !isChanged || isEmpty"
                data-script-save
                @click="save"
            >
                Save
            </Button>
        </template>
        <PagePanelLayout v-model:share="share" :panel="panel" :is-panel-alone="isFlowLarge" data-script-editor>
            <section class="flex min-h-0 min-w-0 flex-1 flex-col" aria-label="Script">
                <template v-if="offeredText !== null">
                    <div
                        class="flex flex-none items-center gap-3 border-b border-line px-4 py-2 text-small text-text-2"
                        role="status"
                        data-script-offered
                    >
                        <span class="min-w-0 flex-1">This script was changed while you were typing.</span>
                        <Button variant="bordered" size="small" data-script-take-over @click="takeOver(offeredText)">
                            Take that version
                        </Button>
                    </div>
                </template>
                <template v-if="taken">
                    <div
                        class="flex flex-none items-center gap-3 border-b border-line px-4 py-2 text-small text-text-2"
                        role="status"
                        data-script-taken
                    >
                        <span class="min-w-0 flex-1">{{ takenLines }}</span>
                        <Button variant="bordered" size="small" data-script-undo @click="undoTaken">Undo</Button>
                    </div>
                </template>
                <div
                    class="relative flex min-h-0 flex-1 flex-col overflow-hidden bg-bg"
                    :style="scheme?.variables"
                    :data-script-colors="schemeKey"
                >
                    <div ref="host" class="script-source min-h-0 flex-1 overflow-hidden font-mono text-small" />
                    <template v-if="isEmpty">
                        <div
                            class="pointer-events-none absolute inset-x-0 top-10 bottom-7 flex flex-col items-center justify-center p-6 text-center"
                            data-script-empty
                        >
                            <p class="text-empty font-medium text-text-2">No script yet</p>
                            <p class="mt-1 mb-3.5 max-w-105 text-field text-text-3">
                                A script reacts to what an agent does. It starts with ON and the moment, such as ON
                                StopRequested, and ends with END.
                            </p>
                            <Button
                                variant="bordered"
                                class="pointer-events-auto"
                                data-script-example
                                @click="writeExample"
                            >
                                Start from an example
                            </Button>
                        </div>
                    </template>
                    <footer
                        class="flex h-7 flex-none items-center gap-3.5 border-t border-line bg-bg-2 px-4 text-badge whitespace-nowrap text-text-3"
                    >
                        <span class="flex-1 tabular-nums" data-script-cursor
                            >Ln {{ cursor.line }}, Col {{ cursor.column }}</span
                        >
                        <span>Ctrl Space completes</span>
                        <span>Checks as you type</span>
                    </footer>
                </div>
            </section>
            <template v-if="panel.component" #panel>
                <component
                    :is="pageComponent(panel.component)"
                    v-bind="{ ...$attrs, script, compilation, isLarge: isFlowLarge }"
                    @line="goToLine"
                    @large="(isLarge: boolean) => (flowPosition = isLarge ? 'large' : 'beside')"
                />
            </template>
        </PagePanelLayout>
    </RecordReader>
</template>

<style scoped>
.script-source :deep(.cm-editor) {
    height: 100%;
    background: var(--bg);
    color: var(--text);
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
    background: var(--bg-2);
    color: var(--script-line-number, var(--text-3));
    border-right: 1px solid var(--line);
}
.script-source :deep(.cm-activeLine),
.script-source :deep(.cm-activeLineGutter) {
    background: var(--script-active-line, color-mix(in srgb, var(--text) 5%, transparent));
}
.script-source :deep(.cm-activeLineGutter) {
    color: var(--text-3);
}
.script-source :deep(.cm-editor .cm-scroller > .cm-selectionLayer .cm-selectionBackground) {
    background: var(--sel);
}
.script-source :deep(.cm-cursor) {
    border-left-color: var(--text);
}
.script-source :deep(.cm-tooltip) {
    color: var(--text);
    background: var(--script-raised, var(--bg));
    border: 1px solid var(--border-2);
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
    color: var(--text);
    background: var(--sel);
}
.script-source :deep(.cm-completionDetail) {
    color: var(--text-3);
    font-style: normal;
}
.script-source :deep(.cm-completionInfo) {
    width: 14rem;
    padding: 10px 12px;
    font-family: var(--font-sans);
}
.script-source :deep(.cm-completionSection) {
    padding: 5px 8px 2px;
    color: var(--text-3);
    font-family: var(--font-sans);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.script-source :deep(.cm-script-problem-message) {
    padding: 2px 16px 4px 12px;
}
.script-source :deep(.cm-script-problem-message p) {
    padding: 6px 10px;
    border-radius: 6px;
    background: color-mix(in srgb, var(--danger) 14%, transparent);
    color: var(--text);
    font-family: var(--font-sans);
    font-size: 12px;
}
.script-source :deep(.cm-script-problem-line) {
    position: relative;
}
.script-source :deep(.cm-lineNumbers .cm-gutterElement) {
    padding-left: 16px;
}
.script-source :deep(.cm-lineNumbers .cm-script-problem-line::before) {
    content: "";
    position: absolute;
    top: 6px;
    left: 4px;
    width: 8px;
    height: 8px;
    border-radius: 999px;
    background: var(--danger);
}
.script-source :deep(.cm-script-changed) {
    background: color-mix(in srgb, var(--tone-good) 14%, transparent);
}
.script-source :deep(.cm-lineNumbers .cm-script-changed-line) {
    box-shadow: inset 3px 0 0 var(--tone-good);
}
</style>
