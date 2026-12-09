<script setup lang="ts">
import { autocompletion } from "@codemirror/autocomplete";
import { forceLinting, lintGutter, linter, setDiagnostics } from "@codemirror/lint";
import { Compartment, EditorState, StateEffect, StateField } from "@codemirror/state";
import { undo } from "@codemirror/commands";
import { Decoration, WidgetType } from "@codemirror/view";
import { EditorView, basicSetup } from "codemirror";
import type { ProfileDraftData, ProfileScriptData } from "@generated/types/profiles";
import type {
    ScriptExample,
    ScriptTemplateChoiceList,
    ScriptTestRunData,
    ScriptTestSummaryData,
    TemplateInsertion,
} from "@domain/scripts/exports/types";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import ToastSurface from "@components/feedback/ToastSurface.vue";
import Icon from "@components/icon/Icon.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { router } from "@inertiajs/vue3";
import ScriptValidationPanel from "./ScriptValidationPanel.vue";
import { ScriptTemplatePicker } from "@domain/scripts/exports/components";
import { scriptEditorKeys } from "./scriptEditorKeys";
import { SaveScriptTemplateDialog } from "@domain/scripts/exports/components";
import { fillText } from "@shared/fillText";
import { keyedPost, useKeyedForm } from "@shared/keyedPost";
import { useIsStale } from "@shared/windowFreshness";
import { panelContentOf } from "@shared/panelContents";
import type { FormData, PagePanelData } from "@shared/CoreTypes";
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, shallowRef, watch } from "vue";
import { editorDiagnostics, scriptHighlighting, type ScriptVocabulary } from "@domain/scripts/exports/language";
import { ScriptTestPanel } from "@domain/scripts/exports/components";
import { scriptCompletions } from "./scriptCompletions";
import Tabs from "@components/tabs/Tabs.vue";

const props = defineProps<{
    script: ProfileScriptData;
    title: string;
    validationForm: FormData;
    editForm: FormData;
    editorPanels: PagePanelData[];
    testForm: FormData;
    latestTest: ScriptTestSummaryData | null;
    testRuns?: ScriptTestRunData[];
    testInputs?: Record<string, Record<string, string>>;
    playSetup?: Record<string, string[]>;
    examples?: ScriptExample[];
    templates?: ScriptTemplateChoiceList;
    loadTemplateForm: FormData;
    saveTemplateForm: FormData;
    saveForm: FormData;
    texts: Record<string, string>;
    readFailed: boolean;
}>();

const emit = defineEmits<{ retryRead: [] }>();
const say = (key: string, fields: Record<string, number> = {}) => fillText(props.texts[key], fields);
const initial = props.script.draft;
const draft = ref<ProfileDraftData>(initial);
const working = shallowRef(initial);
const revision = computed(() => working.value.revision);
const editing = useKeyedForm();
const loadingTemplate = useKeyedForm();
const saving = useKeyedForm();
const writes = [editing, loadingTemplate, saving];
const isWriting = computed(() => writes.some((write) => write.form.processing || write.checkingReceipt.value));
const unanswered = computed(() => writes.find((write) => write.uncertain.value !== undefined));
const hasConflict = ref(false);
let editTimer: ReturnType<typeof setTimeout> | undefined;
let isApplying = false;
let pendingEdit:
    | {
          key: string;
          source: string;
          body: { working_version: number; start: number; before: string; after: string };
      }
    | undefined;
let pendingSave: { key: string; workingVersion: number; savedRevision: number } | undefined;
const notice = ref("");
const saved = ref<number>();
const isSaving = computed(() => saving.form.processing);
const isChecking = ref(false);
const validationFailed = ref(false);
const languageChanged = ref(false);
const isChecked = ref(initial.catalogueDigest === props.script.language.catalogueDigest);
const isStarting = ref(initial.source === "");
const pickingTemplate = ref(false);
const savingTemplate = ref(false);
const templateSnapshot = ref("");
const templateError = ref("");
const highlighting = new Compartment();
const showsShared = ref(false);
const cursor = ref({ line: 1, column: 1 });
let sentValidation = 0;
let editWaits = false;
let saveRequested = false;
const isWindowStale = useIsStale();
const isStale = computed(() => isWindowStale.value || props.readFailed);
const panels = computed(() => props.editorPanels.flatMap((panel) => {
    const load = panelContentOf(panel.component);

    return load === null ? [] : [{ ...panel, view: defineAsyncComponent(load) }];
}));
const diagnostics = computed(() => (isChecked.value ? draft.value.diagnostics : []));
const problemCount = computed(() => diagnostics.value.length);
const testFailures = computed(() => props.latestTest?.failedSteps);
const tabs = computed(() => {
    const shown = [
        { key: "check", label: say("check"), count: problemCount.value || undefined },
        { key: "test", label: say("test"), count: testFailures.value || undefined },
    ];

    return [...shown, ...panels.value.map(({ key, label }) => ({ key, label, count: undefined }))];
});
const sharedDraft = computed(() => props.script.draft);
const languageEvents = computed(() => props.script.language.events);
const statusLabel = computed(() => {
    if (isChecking.value) return say("checking");
    if (validationFailed.value) return say("checkFailed");
    if (!isChecked.value) return say("waiting");
    if (problemCount.value === 0) return say("clean");
    if (problemCount.value === 1) return say("problem");
    return say("problems", { count: problemCount.value });
});
const statusTone = computed(() => {
    if (isChecking.value) return "busy";
    if (validationFailed.value || problemCount.value > 0) return "danger";
    return isChecked.value ? "good" : "waiting";
});
const tab = ref("check");

/**
 * Opening the test tab loads its runs, inputs and play setup together, and the example library the first time; none of
 * them waits on or delays the script.
 */
function openTest(opened: string): void {
    if (opened !== "test") return;

    const examples = props.examples === undefined ? ["examples"] : [];
    router.reload({ only: ["testRuns", "testInputs", "playSetup", ...examples] });
}

/**
 * The run list follows the newest run only while the test tab shows it.
 */
function followRuns(): void {
    if (tab.value === "test") router.reload({ only: ["testRuns"] });
}
const host = ref<HTMLElement | null>(null);
const editor = shallowRef<EditorView | null>(null);
const editorSource = ref(draft.value.source);
const changedLine = ref<number | null>(null);
const problemLines = StateEffect.define<ProfileDraftData["diagnostics"]>();
class ProblemLine extends WidgetType {
    constructor(private readonly problem: ProfileDraftData["diagnostics"][number]) {
        super();
    }

    toDOM(): HTMLElement {
        const item = document.createElement("div");
        item.className = "cm-problem-detail";
        const code = document.createElement("code");
        code.textContent = this.problem.code;
        const message = document.createElement("span");
        message.textContent = this.problem.message;
        item.append(code, message);
        return item;
    }
}

const problemLinesField = StateField.define({
    create: () => Decoration.none,
    update(marks, transaction) {
        const effect = transaction.effects.find((entry) => entry.is(problemLines));
        if (effect === undefined || !effect.is(problemLines)) {
            return transaction.docChanged ? Decoration.none : marks;
        }

        return Decoration.set(
            effect.value
                .filter((problem) => problem.line >= 1 && problem.line <= transaction.state.doc.lines)
                .map((problem) =>
                    Decoration.widget({ widget: new ProblemLine(problem), block: true, side: 1 }).range(
                        transaction.state.doc.line(problem.line).to,
                    ),
                ),
            true,
        );
    },
    provide: (field) => EditorView.decorations.from(field),
});

const sharedLines = StateEffect.define<{ from: number; to: number }>();
const sharedLinesField = StateField.define({
    create: () => Decoration.none,
    update(marks, transaction) {
        const change = transaction.effects.find((effect) => effect.is(sharedLines));
        if (change === undefined || !change.is(sharedLines)) return marks.map(transaction.changes);

        const lines = [];
        const first = transaction.state.doc.lineAt(change.value.from).number;
        const last = transaction.state.doc.lineAt(change.value.to).number;
        for (let line = first; line <= last; line++) {
            lines.push(Decoration.line({ class: "cm-shared-line" }).range(transaction.state.doc.line(line).from));
        }

        return Decoration.set(lines);
    },
    provide: (field) => EditorView.decorations.from(field),
});

const vocabulary = computed<ScriptVocabulary>(() => ({
    keywords: props.script.language.keywords.filter((keyword) => keyword.isAvailable).map((keyword) => keyword.token),
    members: Object.fromEntries(
        props.script.language.objects
            .filter((object) => object.isAvailable)
            .map((object) => [object.key, Object.keys(object.members)]),
    ),
    commands: draft.value.commands.map((command) => command.key),
    events: props.script.language.events,
    hooks: props.script.language.hooks,
    dispatches: props.script.language.commands,
}));

function text(): string {
    return editorSource.value;
}

/**
 * Checks the text through the page's own action; the answer's one-time flash holds what checking found, and one
 * answered for older text is dropped.
 */
function validate(): Promise<void> {
    const source = text();
    if (isStarting.value || languageChanged.value) return Promise.resolve();

    const request = ++sentValidation;
    isChecking.value = true;
    validationFailed.value = false;
    const isCurrent = () => request === sentValidation && source === text();
    const failed = () => {
        if (!isCurrent()) return;

        isChecked.value = false;
        validationFailed.value = true;
    };
    const commands = commandDefinitions();

    return new Promise((done) => {
        keyedPost(props.validationForm.url, { profile: draft.value.profile, source, commands }, crypto.randomUUID(), {
            onAccepted: (flash) => {
                const checked = flash.checkedDraft as ProfileDraftData | undefined;

                if (!isCurrent()) return;
                if (checked === undefined) {
                    failed();
                    return;
                }

                languageChanged.value = checked.catalogueDigest !== props.script.language.catalogueDigest;

                draft.value = { ...checked, source };
                isChecked.value = true;
            },
            onRefused: failed,
            onUncertain: failed,
            onFinish: () => {
                if (request === sentValidation) isChecking.value = false;
                done();
            },
        });
    });
}

function replacement(before: string, after: string) {
    const oldPoints = Array.from(before);
    const newPoints = Array.from(after);
    let prefix = 0;
    while (prefix < oldPoints.length && oldPoints[prefix] === newPoints[prefix]) {
        prefix++;
    }

    let oldEnd = oldPoints.length;
    let newEnd = newPoints.length;
    while (oldEnd > prefix && newEnd > prefix && oldPoints[oldEnd - 1] === newPoints[newEnd - 1]) {
        oldEnd--;
        newEnd--;
    }

    const leading = oldPoints.slice(0, prefix).join("");
    return {
        from: leading.length,
        to: oldPoints.slice(0, oldEnd).join("").length,
        byteStart: new TextEncoder().encode(leading).length,
        before: oldPoints.slice(prefix, oldEnd).join(""),
        after: newPoints.slice(prefix, newEnd).join(""),
    };
}

function showText(source: string): void {
    const view = editor.value;
    if (view === null || source === text()) {
        return;
    }

    const edit = replacement(text(), source);
    isApplying = true;
    try {
        changedLine.value = view.state.doc.lineAt(edit.from).number;
        view.dispatch({
            changes: { from: edit.from, to: edit.to, insert: edit.after },
            effects: sharedLines.of({ from: edit.from, to: edit.from + edit.after.length }),
        });
    } finally {
        isApplying = false;
    }
}

function receiveDraft(received: ProfileDraftData, sent: string): void {
    const local = text();
    working.value = received;

    if (local === sent) {
        showText(received.source);
        return;
    }

    if (sent === received.source) {
        return;
    }

    const edit = replacement(sent, local);
    const remote = replacement(sent, received.source);
    const lineStart = sent.lastIndexOf("\n", edit.from - 1) + 1;
    const lineEnd = sent.indexOf("\n", edit.to);
    const beforeRemote = lineEnd >= 0 && lineEnd < remote.from;
    const afterRemote = lineStart > remote.to;

    if (!beforeRemote && !afterRemote) {
        hasConflict.value = true;
        notice.value = "";
        return;
    }

    const offset = afterRemote ? remote.after.length - remote.before.length : 0;
    showText(received.source.slice(0, edit.from + offset) + edit.after + received.source.slice(edit.to + offset));
}

function receiveSharedDraft(): void {
    const received = props.script.draft;
    const current = working.value;
    const isOlderThanWorking = received.workingVersion < current.workingVersion || received.revision < current.revision;
    if (isWriting.value || hasConflict.value || isOlderThanWorking) return;

    if (text() !== current.source) {
        if (received.revision > current.revision) hasConflict.value = true;
        return;
    }

    receiveDraft(received, current.source);
    draft.value = received;
    isChecked.value = received.catalogueDigest === props.script.language.catalogueDigest;
}

watch(() => props.script.draft, receiveSharedDraft);
watch(tab, openTest);
watch(() => props.latestTest, followRuns);
watch(vocabulary, (current) => {
    editor.value?.dispatch({ effects: highlighting.reconfigure(scriptHighlighting(current)) });
});

/** What a save that nobody waits on does once it lands. */
function afterNothing(): void {}

function scheduleEdit(): void {
    clearTimeout(editTimer);
    editTimer = setTimeout(() => persist(), 500);
}

function persist(onSaved: () => void = afterNothing): void {
    clearTimeout(editTimer);
    if (isWriting.value) {
        editWaits = true;
        return;
    }
    if (unanswered.value !== undefined || hasConflict.value || isStale.value || languageChanged.value) {
        saveRequested = false;
        return;
    }
    editWaits = false;

    const source = text();
    const current = working.value;
    if (source === current.source) {
        onSaved();
        return;
    }

    const change = replacement(current.source, source);
    const intent = pendingEdit ?? {
        key: crypto.randomUUID(),
        source,
        body: { working_version: current.workingVersion, start: change.byteStart, before: change.before, after: change.after },
    };
    pendingEdit = intent;
    let accepted = false;
    editing.send(
        props.editForm.url,
        intent.body,
        intent.key,
        {
            onAccepted: (flash) => {
                const edited = flash.editedDraft as ProfileDraftData | undefined;
                if (edited === undefined) {
                    notice.value = say("noDraft");
                    return;
                }

                accepted = true;
                pendingEdit = undefined;
                receiveDraft(edited, intent.source);
                if (edited.revision > current.revision) hasConflict.value = true;
                draft.value = edited;
                isChecked.value = text() === edited.source;
            },
            onRefused: (reason) => {
                pendingEdit = undefined;
                hasConflict.value = props.script.draft.workingVersion > current.workingVersion;
                notice.value = reason ?? say("editRefused");
            },
            onUncertain: () => (notice.value = say("noAnswer")),
            onFinish: () => {
                if (!accepted || hasConflict.value) {
                    saveRequested = false;
                    return;
                }

                receiveSharedDraft();
                if (text() !== working.value.source || editWaits) {
                    persist(onSaved);
                    return;
                }

                onSaved();
            },
        },
        ["script"],
    );
}

function useSharedDraft(): void {
    showsShared.value = false;
    const received = props.script.draft;
    const shared = received.workingVersion >= working.value.workingVersion ? received : working.value;
    showText(shared.source);
    working.value = shared;
    draft.value = shared;
    hasConflict.value = false;
    pendingEdit = undefined;
    isChecked.value = true;
    notice.value = "";
}

function saveOverShared(): void {
    working.value = props.script.draft;
    hasConflict.value = false;
    showsShared.value = false;
    pendingEdit = undefined;
    save();
}

function reloadLanguage(): void {
    router.reload({
        only: ["script"],
        preserveErrors: true,
        onSuccess: () => {
            languageChanged.value = false;
            if (editor.value !== null) forceLinting(editor.value);
            scheduleEdit();
        },
    });
}

function startWriting(): void {
    isStarting.value = false;
    editor.value?.focus();
}

function commandDefinitions() {
    return Object.fromEntries(
        draft.value.commands.map((command) => [
            command.key,
            {
                executable: command.executable,
                arguments: command.arguments,
                directory: command.folder,
                effects: command.effects,
                timeout_seconds: command.timeoutSeconds,
            },
        ]),
    );
}

function openSaveTemplate(): void {
    templateSnapshot.value = text();
    savingTemplate.value = true;
}

function openTemplatePicker(): void {
    templateError.value = "";
    pickingTemplate.value = true;
}

function insertTemplate(template: string, insertion: TemplateInsertion): void {
    if (isWriting.value) return;
    persist(() => requestTemplate(template, insertion));
}

function requestTemplate(template: string, insertion: TemplateInsertion): void {
    const before = text();
    templateError.value = "";
    loadingTemplate.send(
        props.loadTemplateForm.url,
        {
            template,
            insertion,
            version: working.value.workingVersion,
        },
        crypto.randomUUID(),
        {
            onAccepted: (flash) => {
                const edited = flash.editedDraft as ProfileDraftData | undefined;
                if (edited === undefined) {
                    templateError.value = say("templateFailed");
                    return;
                }

                receiveDraft(edited, before);
                draft.value = edited;
                isChecked.value = text() === edited.source;
                pickingTemplate.value = false;
                startWriting();
            },
            onRefused: (reason) => {
                templateError.value = reason ?? say("templateFailed");
            },
            onUncertain: () => {
                templateError.value = say("templateFailed");
            },
            onFinish: () => {
            },
        },
        ["script"],
    );
}

function useExample(source: string): void {
    startWriting();
    const view = editor.value;
    if (view === null) return;
    view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: source } });
}

function save(): void {
    if (saveRequested) return;
    saveRequested = true;
    persist(() => {
        saveRequested = false;
            notice.value = "";
        const workingVersion = working.value.workingVersion;
        const savedRevision = revision.value;
        if (pendingSave?.workingVersion !== workingVersion || pendingSave.savedRevision !== savedRevision) {
            pendingSave = { key: crypto.randomUUID(), workingVersion, savedRevision };
        }
        saving.send(
            props.saveForm.url,
            { workingVersion, savedRevision },
            pendingSave.key,
            {
                onAccepted: (flash) => {
                    const savedRevision = flash.savedRevision;
                    if (typeof savedRevision === "number") {
                        pendingSave = undefined;
                        working.value = { ...working.value, revision: savedRevision };
                        saved.value = savedRevision;
                    }
                },
                onRefused: (reason) => {
                    pendingSave = undefined;
                    hasConflict.value = props.script.draft.revision > savedRevision;
                    notice.value = reason ?? say("saveRefused");
                    if (editor.value !== null) forceLinting(editor.value);
                },
                onUncertain: () => (notice.value = say("noAnswer")),
                onFinish: () => {
                        receiveSharedDraft();
                    if (text() !== working.value.source) {
                        scheduleEdit();
                    }
                },
            },
            ["script"],
        );
    });
}

onMounted(() => {
    if (host.value === null) {
        return;
    }

    editor.value = new EditorView({
        doc: draft.value.source,
        parent: host.value,
        extensions: [
            basicSetup,
            EditorState.lineSeparator.of("\n"),
            sharedLinesField,
            problemLinesField,
            lintGutter(),
            ...scriptEditorKeys(),
            EditorView.contentAttributes.of({ "aria-label": say("source") }),
            EditorView.updateListener.of((change) => {
                if (change.docChanged || change.selectionSet) {
                    const position = change.state.selection.main.head;
                    const line = change.state.doc.lineAt(position);
                    cursor.value = {
                        line: line.number,
                        column: Array.from(line.text.slice(0, position - line.from)).length + 1,
                    };
                }
                if (!change.docChanged) return;

                editorSource.value = change.state.doc.toString();
                isStarting.value = false;
                isChecked.value = false;
                validationFailed.value = false;
                saved.value = undefined;
                if (!isApplying) scheduleEdit();
            }),
            highlighting.of(scriptHighlighting(vocabulary.value)),
            autocompletion({
                override: [
                    (context) => scriptCompletions(context, props.script.language, vocabulary.value, props.texts),
                ],
            }),
            linter(
                async () => {
                    await validate();
                    return editor.value === null ? [] : editorDiagnostics(editor.value.state.doc, diagnostics.value);
                },
                { delay: 400 },
            ),
        ],
    });
    showProblems();
});

function showProblems(): void {
    const view = editor.value;
    if (view === null) return;
    view.dispatch(setDiagnostics(view.state, editorDiagnostics(view.state.doc, diagnostics.value)), {
        effects: problemLines.of(diagnostics.value),
    });
}

watch(diagnostics, showProblems, { flush: "post" });

function undoSharedEdit(): void {
    if (editor.value !== null) {
        undo(editor.value);
        changedLine.value = null;
    }
}

function selectLine(number: number): void {
    const view = editor.value;

    if (view === null || number > view.state.doc.lines) {
        return;
    }

    const line = view.state.doc.line(number);
    view.dispatch({ selection: { anchor: line.from, head: line.to }, scrollIntoView: true });
    view.focus();
}

onBeforeUnmount(() => {
    clearTimeout(editTimer);
    editor.value?.destroy();
});
</script>

<template>
    <PageHeader :title="title">
        <template #detail>
            <span class="text-small text-text-3">{{
                revision > 0 ? say("revision", { revision, version: working.workingVersion }) : say("firstRevision")
            }}</span>
        </template>
        <template #actions>
            <StateBadge :label="statusLabel" :tone="statusTone" />
            <Button
                variant="bordered"
                :disabled="isStale || hasConflict || languageChanged"
                @click="openTemplatePicker"
            >
                {{ loadTemplateForm.sendLabel }}
            </Button>
            <Button variant="bordered" :disabled="isStarting || isStale" @click="openSaveTemplate">
                {{ saveTemplateForm.sendLabel }}
            </Button>
            <Button
                variant="primary"
                :pending="isSaving"
                :disabled="isStarting || isStale || isWriting || hasConflict || languageChanged || validationFailed"
                @click="save"
                >{{ isSaving ? say("saving") : saveForm.sendLabel }}</Button
            >
        </template>
    </PageHeader>

    <Button v-if="unanswered" size="sm" variant="bordered" :pending="unanswered.checkingReceipt.value" @click="unanswered.retry">
        Check script change
    </Button>
    <p v-if="unanswered?.form.errors.command" role="alert">{{ unanswered.form.errors.command }}</p>
    <template v-if="readFailed || hasConflict || languageChanged || notice">
        <div class="px-4 pt-3">
            <template v-if="readFailed">
                <StatusBanner :title="say('readError')" :detail="say('noAnswer')" tone="warning">
                    <template #actions>
                        <Button size="sm" variant="bordered" @click="emit('retryRead')">{{ say("retry") }}</Button>
                    </template>
                </StatusBanner>
            </template>
            <template v-else-if="hasConflict">
                <StatusBanner :title="say('conflict')" :detail="say('conflictDetail')" tone="warning">
                    <template #actions>
                        <Button size="sm" variant="bordered" @click="showsShared = !showsShared">
                            {{
                                showsShared ? say("hideShared") : say("openShared", { revision: sharedDraft.revision })
                            }}
                        </Button>
                        <Button size="sm" variant="primary" :disabled="isStale" @click="saveOverShared">
                            {{ say("saveOverShared", { revision: sharedDraft.revision + 1 }) }}
                        </Button>
                    </template>
                </StatusBanner>
            </template>
            <template v-else-if="languageChanged">
                <StatusBanner :title="say('languageChanged')" :detail="say('languageDetail')" tone="warning">
                    <template #actions>
                        <Button size="sm" variant="primary" @click="reloadLanguage">{{ say("reloadLanguage") }}</Button>
                    </template>
                </StatusBanner>
            </template>
            <template v-else>
                <StatusBanner :title="say('saveRefused')" :detail="notice" tone="danger">
                    <template v-if="diagnostics.length" #actions>
                        <Button size="sm" variant="bordered" @click="selectLine(diagnostics[0].line)">{{
                            say("firstProblem")
                        }}</Button>
                    </template>
                </StatusBanner>
            </template>
            <template v-if="hasConflict && showsShared">
                <div class="my-2 rounded-menu border border-line bg-bg-2 p-3">
                    <pre class="max-h-40 overflow-auto font-mono text-small">{{ sharedDraft.source }}</pre>
                    <Button size="sm" variant="bordered" @click="useSharedDraft">{{ say("useShared") }}</Button>
                </div>
            </template>
        </div>
    </template>

    <div class="grid min-h-0 flex-1 md:grid-cols-[minmax(0,1fr)_min(40%,440px)]">
        <section :aria-label="say('source')" class="min-h-80 min-w-0 p-4 md:min-h-0">
            <div class="flex h-full flex-col overflow-hidden rounded-menu border border-border-2 bg-bg">
                <template v-if="changedLine !== null">
                    <div
                        class="flex items-center gap-2 border-b border-line bg-tone-good/10 px-3 py-1.5 text-small"
                        role="status"
                    >
                        <Icon name="pencil" :size="13" class="text-tone-good" />
                        <span class="flex-1">{{ say("sharedChange", { line: changedLine }) }}</span>
                        <Button size="sm" variant="bordered" @click="selectLine(changedLine)">{{ say("show") }}</Button>
                        <Button size="sm" variant="bordered" @click="undoSharedEdit">{{ say("undo") }}</Button>
                    </div>
                </template>
                <div class="relative min-h-0 flex-1">
                    <div ref="host" class="script-source h-full" />
                    <template v-if="isStarting">
                        <EmptyState fill density="panel" :title="say('empty')" :text="say('emptyDetail')">
                            <div class="flex flex-wrap justify-center gap-2">
                                <Button variant="primary" @click="openTemplatePicker">{{
                                    loadTemplateForm.sendLabel
                                }}</Button>
                                <Button variant="bordered" @click="startWriting">{{ say("scratch") }}</Button>
                            </div>
                        </EmptyState>
                    </template>
                </div>
                <footer
                    class="flex flex-none items-center gap-3.5 border-t border-line bg-bg-2 px-3 py-1.5 text-small text-text-3"
                >
                    <span class="mr-auto tabular-nums">{{ say("cursor", cursor) }}</span>
                    <span>{{ say("complete") }}</span>
                    <span>{{ say("checksAsYouType") }}</span>
                </footer>
            </div>
        </section>

        <aside class="flex min-h-0 min-w-0 flex-col border-l border-line bg-bg-2" :aria-label="say('panel')">
            <Tabs v-model="tab" fill variant="filters" :tabs="tabs" :label="say('panel')">
                <template #check>
                    <ScriptValidationPanel
                        :draft="draft"
                        :diagnostics="diagnostics"
                        :texts="texts"
                        :status="statusLabel"
                        :is-checked="isChecked"
                        :is-failed="validationFailed"
                        :selected-line="cursor.line"
                        @select-line="selectLine"
                        @retry="editor && forceLinting(editor)"
                    />
                </template>
                <template #test>
                    <ScriptTestPanel
                        :runs="testRuns"
                        :recordings="playSetup"
                        :hook-inputs="testInputs"
                        :form="testForm"
                        :examples="examples"
                        :events="languageEvents"
                        :working-version="working.workingVersion"
                        :can-run="!isWriting && !hasConflict && !isStale && text() === working.source"
                        :can-use-example="isStarting || text() === ''"
                        :source="text()"
                        :texts="texts"
                        @use-example="useExample"
                        @select-line="selectLine"
                    />
                </template>
                <template v-for="panel in panels" :key="panel.key" #[panel.key]>
                    <template v-if="tab === panel.key">
                        <component
                            :is="panel.view"
                            :working-version="working.workingVersion"
                            :texts="texts"
                            :has-tests="latestTest !== null"
                            @show-tests="tab = 'test'"
                        />
                    </template>
                </template>
            </Tabs>
        </aside>
    </div>

    <template v-if="pickingTemplate">
        <ScriptTemplatePicker
            :choices="templates"
            :busy="isWriting || isStale || hasConflict || languageChanged"
            :texts="texts"
            :error="templateError"
            @close="pickingTemplate = false"
            @insert="insertTemplate"
        />
    </template>
    <template v-if="savingTemplate">
        <SaveScriptTemplateDialog
            :action="saveTemplateForm"
            :name-label="say('templateName')"
            :description-label="say('templateDescription')"
            :source="templateSnapshot"
            :commands="commandDefinitions()"
            @close="savingTemplate = false"
        />
    </template>

    <template v-if="saved !== undefined">
        <ToastSurface class="fixed right-4 bottom-4 z-20" tone="success" role="status">
            <template #leading><Icon name="tick" :size="14" /></template>
            {{ say("saved", { revision: saved }) }}
        </ToastSurface>
    </template>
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
.script-source :deep(.cm-shared-line) {
    background: color-mix(in srgb, var(--color-tone-good) 12%, transparent);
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
.script-source :deep(.cm-script-completion) {
    display: grid;
    gap: 6px;
    font-size: 12px;
}
.script-source :deep(.cm-script-completion code) {
    padding: 4px;
    background: var(--color-chip);
}
.script-source :deep(.cm-script-completion small) {
    color: var(--color-text-3);
}
.script-source :deep(.cm-problem-detail) {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 2px 16px 4px 12px;
    padding: 4px 10px;
    border-radius: 6px;
    background: color-mix(in srgb, var(--color-danger) 12%, transparent);
    font-family: var(--font-sans);
    font-size: 12px;
}
.script-source :deep(.cm-problem-detail code) {
    color: var(--color-danger);
}
</style>
