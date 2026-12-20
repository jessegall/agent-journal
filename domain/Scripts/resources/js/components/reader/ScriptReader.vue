<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { autocompletion } from "@codemirror/autocomplete";
import { EditorSelection, EditorState } from "@codemirror/state";
import { EditorView } from "@codemirror/view";
import { syntaxHighlighting } from "@codemirror/language";
import { basicSetup } from "codemirror";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import Select from "@components/form/Select.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { compile, format, update } from "@generated/routes/scripts";
import { draftFor, dropDrafts, keepDraft, retireDraft, type ScriptDraft } from "../../scriptDrafts";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import ScriptNotice from "../feedback/ScriptNotice.vue";
import EmptyScript from "./EmptyScript.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { pageComponent } from "@layouts/pageComponents";
import { useHistoryScope } from "@shared/scopedHistoryKey";
import { useStoredChoice } from "@shared/useStoredChoice";
import type { ScriptCompilationData, ScriptCompilationPage } from "@generated/types/scripts";
import { scriptColorSchemes } from "../../scriptColorSchemes";
import { editorKeys } from "@shared/editorKeys";
import { differenceOf, scriptMarks, showChangedLines, showProblems } from "../../scriptMarks";
import { scriptColors, scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../../scriptLanguage";
import { translate } from "@shared/translate";

/**
 * A script beside the scripts list, as an editor: its working copy, kept and checked as it is typed, the Save that
 * makes it run, and beside it the panel the page opened, whose tab and component any domain adds.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const PROPS =
    defineProps<Pick<Required<ScriptCompilationPage>, "reader" | "vocabulary" | "script" | "compilation" | "panel">>();

const COMPILE_AFTER_MS = 600;

const EXAMPLE = `USE Journal.Agents.Hooks

GLOBAL SCOPE Journal.Actors.Scope.Agent

ON StopRequested AS hook
  IF hook.closingWords IS EMPTY
    SEND "Say in one line what you did."
  END
END
`;

const SCHEME_CHOICES = scriptColorSchemes.map((choice) => ({ value: choice.key, label: choice.label }));

// ----------[ State ]----------

const host = ref<HTMLElement | null>(null);
const cursor = ref({ line: 1, column: 1 });
const isSaving = ref(false);
const isFormatting = ref(false);
const typedText = ref(startText());
const baseSource = ref(startBase());
const checked = ref<ScriptCompilationData | null>(null);
const isKeptHere = ref(true);
const isEmpty = ref(typedText.value === "");
let view: EditorView | null = null;
let compileTimer: ReturnType<typeof setTimeout> | null = null;
let keptText = typedText.value;
const offeredText = ref<string | null>(null);
const taken = ref<{ textBefore: string; baseBefore: string; from: number; to: number } | null>(null);

// ----------[ Composables ]----------

const viewerScope = useHistoryScope();

const schemeKey = useStoredChoice(
    "script-color-scheme",
    scriptColorSchemes.map((scheme) => scheme.key),
);

const flowPosition = useStoredChoice("script-flow-position", ["beside", "large"]);

// ----------[ Computed ]----------

const shownCompilation = computed(() => checked.value ?? PROPS.compilation);
const problems = computed(() => shownCompilation.value.problems);
const problemCount = computed(() => problems.value.length);
const isChanged = computed(() => typedText.value !== PROPS.script.source);

const status = computed(() => {
    if (problemCount.value > 0) {
        return { text: problemCountText(), look: "text-danger" };
    }

    if (!isKeptHere.value) return { text: translate("scripts.frontend.reader.not_kept_here"), look: "text-danger" };

    if (isChanged.value) return { text: translate("scripts.frontend.reader.not_saved_yet"), look: "text-text-3" };

    return { text: translate("scripts.frontend.reader.saved"), look: "text-tone-good" };
});

const scheme = computed(() => scriptColorSchemes.find((candidate) => candidate.key === schemeKey.value));
const isFlowLarge = computed(() => PROPS.panel.openKey === "flow" && flowPosition.value === "large");

const takenLines = computed(() => {
    if (taken.value === null) return "";

    const { from, to } = taken.value;

    return from === to
        ? translate("scripts.frontend.reader.line_was_just_changed", { from })
        : translate("scripts.frontend.reader.lines_to_were_just", { from, to });
});

// ----------[ Watchers ]----------

watch(workingText, (text) => {
    if (view === null || isSaving.value || text === baseSource.value) return;

    if (view.state.doc.toString() === baseSource.value) return takeOver(text);

    offeredText.value = text;
});

watch(problems, markProblems);

// ----------[ Lifecycle ]----------

onMounted(() => {
    const vocabulary: ScriptVocabulary = PROPS.vocabulary;
    const state = EditorState.create({
        doc: keptText,
        extensions: [
            basicSetup,
            scriptHighlighting(vocabulary),
            scriptMarks,
            syntaxHighlighting(scriptColors),
            autocompletion({ override: [scriptCompletion(vocabulary)], icons: false }),
            editorKeys(save),
            EditorView.updateListener.of((change) => {
                const head = change.state.selection.main.head;
                const line = change.state.doc.lineAt(head);
                cursor.value = { line: line.number, column: head - line.from + 1 };

                isEmpty.value = change.state.doc.length === 0;
                typedText.value = change.state.doc.toString();

                if (change.docChanged && change.state.doc.toString() !== keptText) {
                    taken.value = null;
                    keepHere();
                    compileSoon();
                }
            }),
        ],
    });

    view = new EditorView({ state, parent: host.value! });
    markProblems();

    if (baseSource.value !== PROPS.script.source) offeredText.value = PROPS.script.source;
});

onBeforeUnmount(() => {
    if (compileTimer !== null) clearTimeout(compileTimer);
    view?.destroy();
});

// ----------[ Methods ]----------

function workingText(): string {
    return PROPS.script.source;
}

function startText(): string {
    return keptDraft()?.text ?? workingText();
}

function startBase(): string {
    return keptDraft()?.base ?? PROPS.script.source;
}

function keptDraft(): ScriptDraft | null {
    const draft = draftFor(useHistoryScope().value, PROPS.script.id);

    return draft !== null && draft.text !== PROPS.script.source ? draft : null;
}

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
    const baseBefore = baseSource.value;
    keptText = text;
    baseSource.value = text;
    offeredText.value = null;
    retireDraft(viewerScope.value, PROPS.script.id);
    const lines = replaceText(text);
    view.dispatch({ effects: showChangedLines.of(lines) });
    if (lines !== null) taken.value = { textBefore, baseBefore, ...lines };
}

function undoTaken(): void {
    if (taken.value === null) return;

    const { textBefore, baseBefore } = taken.value;
    baseSource.value = baseBefore;
    replaceText(textBefore);
    taken.value = null;
    offeredText.value = PROPS.script.source === baseBefore ? null : PROPS.script.source;
    keepHere();
    compileText();
}

function keepHere(): void {
    if (view === null) return;

    keptText = view.state.doc.toString();
    isKeptHere.value = keepDraft(viewerScope.value, PROPS.script.id, keptText, baseSource.value);
}

function compileText(onSuccess: () => void = () => {}): void {
    if (view === null) return;

    if (compileTimer !== null) clearTimeout(compileTimer);
    compileTimer = null;
    keepHere();

    useForm({ text: keptText }).post(compile.url(), {
        preserveScroll: true,
        preserveState: true,
        only: [],
        onSuccess: (page) => {
            checked.value = page.flash.scriptCompilation as ScriptCompilationData;
            onSuccess();
        },
    });
}

function compileSoon(): void {
    if (compileTimer !== null) clearTimeout(compileTimer);
    compileTimer = setTimeout(() => compileText(), COMPILE_AFTER_MS);
}

function problemCountText(): string {
    if (problemCount.value === 1) return translate("scripts.frontend.reader.one_problem");

    return translate("scripts.frontend.reader.problems.count", { count: problemCount.value });
}

function save(): boolean {
    const firstProblem = problems.value[0];

    if (firstProblem) {
        void goToLine(firstProblem.line);

        return true;
    }

    if (compileTimer !== null) {
        compileText(store);

        return true;
    }

    store();

    return true;
}

function store(): void {
    if (problemCount.value > 0 || !isChanged.value || isEmpty.value) return;

    const source = view?.state.doc.toString() ?? typedText.value;
    const scriptId = PROPS.script.id;
    const sentBase = baseSource.value;

    isSaving.value = true;
    useForm({ source, baseSource: sentBase }).post(update.url(PROPS.script.id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => acceptSaved(scriptId, source),
        onError: () => offerNewerSource(sentBase),
        onFinish: () => (isSaving.value = false),
    });
}

function acceptSaved(scriptId: string, savedText: string): void {
    dropDrafts(viewerScope.value, scriptId, savedText);

    if (PROPS.script.id !== scriptId || view === null) return;

    baseSource.value = PROPS.script.source;
    offeredText.value = null;
    checked.value = null;

    if (view.state.doc.toString() === savedText) {
        keptText = PROPS.script.source;
        replaceText(PROPS.script.source);

        return;
    }

    keepHere();
}

function offerNewerSource(sentBase: string): void {
    if (PROPS.script.source !== sentBase) offeredText.value = PROPS.script.source;
}

function formatText(): void {
    if (view === null) return;

    const sentText = view.state.doc.toString();

    isFormatting.value = true;
    useForm({ text: sentText }).post(format.url(PROPS.script.id), {
        only: [],
        preserveScroll: true,
        preserveState: true,
        onSuccess: (page) => {
            if (view?.state.doc.toString() === sentText) replaceText(page.flash.scriptText as string);
        },
        onFinish: () => (isFormatting.value = false),
    });
}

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
    view?.dispatch({ effects: showProblems.of(problems.value) });
}

function writeExample(): void {
    view?.dispatch({ changes: { from: 0, insert: EXAMPLE } });
    view?.focus();
}
</script>

<template>
    <RecordReader :reader="reader" fills>
        <template #headerActions>
            <span
                class="inline-flex items-center gap-1.5 text-small"
                :class="status.look"
                role="status"
                data-script-status
            >
                <span class="size-1.75 rounded-full bg-current" aria-hidden="true" />
                {{ status.text }}
            </span>
            <PrimaryButton
                :pending="isSaving"
                :disabled="problemCount === 0 && (!isChanged || isEmpty)"
                data-script-save
                @click="save"
            >
                {{ translate("scripts.frontend.reader.save") }}
            </PrimaryButton>
        </template>
        <PagePanelLayout :panel="panel" :is-panel-alone="isFlowLarge" data-script-editor>
            <section
                class="flex min-h-0 min-w-0 flex-1 flex-col"
                :aria-label="translate('scripts.frontend.reader.script')"
            >
                <template v-if="offeredText">
                    <ScriptNotice
                        :text="translate('scripts.frontend.reader.this_script_was_changed')"
                        data-script-offered
                    >
                        <SecondaryButton size="small" data-script-take-over @click="takeOver(offeredText)">
                            {{ translate("scripts.frontend.reader.take_that_version") }}
                        </SecondaryButton>
                    </ScriptNotice>
                </template>
                <template v-if="compilation.scopeNotice">
                    <ScriptNotice :text="compilation.scopeNotice" data-script-scope-notice />
                </template>
                <template v-if="taken">
                    <ScriptNotice :text="takenLines" data-script-taken>
                        <SecondaryButton size="small" data-script-undo @click="undoTaken">
                            {{ translate("scripts.frontend.reader.undo") }}
                        </SecondaryButton>
                    </ScriptNotice>
                </template>
                <CaptionBar :caption="translate('scripts.frontend.reader.editor')" edge="top" data-script-editor-bar>
                    <Select
                        v-model="schemeKey"
                        class="w-36"
                        :options="SCHEME_CHOICES"
                        :aria-label="translate('scripts.frontend.reader.colours_of_the_editor')"
                        narrow
                        size="small"
                        data-script-colours
                    />
                    <RecordActions :reader="reader" has-page-primary>
                        <SecondaryButton size="small" :pending="isFormatting" data-script-format @click="formatText">
                            {{ translate("scripts.frontend.reader.format") }}
                        </SecondaryButton>
                    </RecordActions>
                </CaptionBar>
                <div
                    class="relative flex min-h-0 flex-1 flex-col overflow-hidden bg-bg"
                    :style="scheme?.variables"
                    :data-script-colors="schemeKey"
                >
                    <div
                        ref="host"
                        data-native-menu
                        class="script-source min-h-0 flex-1 overflow-hidden font-mono text-small"
                    />
                    <template v-if="isEmpty">
                        <EmptyScript @write-example="writeExample" />
                    </template>
                    <footer
                        class="flex h-7 flex-none items-center gap-3.5 border-t border-line bg-bg-2 px-4 text-badge whitespace-nowrap text-text-3"
                    >
                        <span class="flex-1 tabular-nums" data-script-cursor>
                            {{
                                translate("scripts.frontend.reader.ln_col", {
                                    line: cursor.line,
                                    column: cursor.column,
                                })
                            }}
                        </span>
                        <span>{{ translate("scripts.frontend.reader.ctrl_space_completes") }}</span>
                        <span>{{ translate("scripts.frontend.reader.checks_as_you_type") }}</span>
                    </footer>
                </div>
            </section>
            <template v-if="panel.component" #panel>
                <component
                    :is="pageComponent(panel.component)"
                    v-bind="{ ...$attrs, script, compilation: shownCompilation, isLarge: isFlowLarge }"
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
.script-source :deep(.cm-script-problem-words) {
    text-decoration: underline wavy var(--danger);
    text-underline-offset: 3px;
}
.script-source :deep(.cm-script-problem-fix) {
    margin: 4px 0 0 10px;
    padding: 2px 8px;
    border-radius: 6px;
    background: var(--bg-2);
    color: var(--text);
    font-family: var(--font-sans);
    font-size: 12px;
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
