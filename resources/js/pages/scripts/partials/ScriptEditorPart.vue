<script setup lang="ts">
import { autocompletion } from "@codemirror/autocomplete";
import { linter } from "@codemirror/lint";
import { EditorState, Prec, StateEffect, StateField } from "@codemirror/state";
import { undo } from "@codemirror/commands";
import { Decoration } from "@codemirror/view";
import { EditorView, basicSetup } from "codemirror";
import type { ProfileDraftData, ProfileScriptData } from "@generated/types/scripts";
import type { ScriptTestPanelData } from "@generated/types/core";
import Button from "@components/button/Button.vue";
import { keyedPost } from "@shared/keyedPost";
import { useIsStale } from "@shared/windowFreshness";
import { panelContentOf } from "@shared/panelContents";
import type { FormData } from "@shared/CoreTypes";
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, shallowRef, watch } from "vue";
import { editorDiagnostics, scriptCompletion, scriptHighlighting, type ScriptVocabulary } from "../../../scripts/scriptLanguage";
import ScriptTestPanel from "./ScriptTestPanel.vue";
import Tabs from "@components/tabs/Tabs.vue";
import ScriptFlowchart from "./ScriptFlowchart.vue";

/**
 * The owner's editor of one profile's shared script draft: highlighting and completion come from the language the
 * journal reports, diagnostics from its check of the text as it is now, and saving goes in at the revision read. A
 * check answered for older text is dropped, and a changed catalogue asks for the page to be read again. The text typed
 * stays through a refresh, also a failed one, while Save waits for a read that succeeds; 'No problems found' shows only
 * once a check of the text answered. The head bar of its page names the profile.
 */
const props = defineProps<ProfileScriptData & {
    checkForm: FormData;
    editForm: FormData;
    editorPanel?: string;
    testForm: FormData;
    tests: ScriptTestPanelData;
    saveForm: FormData;
    cleanLabel: string;
    problemsLabel: string;
}>();
// A new object per answer, as the window's data prop was.
const data = computed(() => ({ ...props }));

const draft = ref<ProfileDraftData>(data.value.draft);
const working = shallowRef(data.value.draft);
const revision = computed(() => working.value.revision);
const isWriting = ref(false);
const hasConflict = ref(false);
let editTimer: ReturnType<typeof setTimeout> | undefined;
let isApplying = false;
let pendingEdit: {
    key: string;
    source: string;
    body: { version: number; start: number; before: string; after: string };
} | undefined;
let pendingSave: { key: string; workingVersion: number; savedRevision: number } | undefined;
const notice = ref<string>("");
// Whether a check answered for the text as it is now; before that the editor claims nothing about problems.
const isChecked = ref(false);
const isStale = useIsStale();
const chatPanel = computed(() => {
    const load = props.editorPanel === undefined ? null : panelContentOf(props.editorPanel);

    return load === null ? null : defineAsyncComponent(load);
});
const tabs = computed(() => [
    { key: "check", label: "Check" }, { key: "test", label: "Test" },
    ...(chatPanel.value === null ? [] : [{ key: "chat", label: "Chat" }]),
]);
const tab = ref("check");
const host = ref<HTMLElement | null>(null);
const editor = shallowRef<EditorView | null>(null);
const editorSource = ref(draft.value.source);
const changedLine = ref<number | null>(null);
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
    keywords: data.value.language.keywords.filter((keyword) => keyword.isAvailable).map((keyword) => keyword.token),
    members: Object.fromEntries(
        data.value.language.objects
            .filter((object) => object.isAvailable)
            .map((object) => [object.key, Object.keys(object.members)]),
    ),
    commands: draft.value.commands.map((command) => command.key),
    events: data.value.language.events,
    hooks: data.value.language.hooks,
    dispatches: data.value.language.commands,
}));

function text(): string {
    return editorSource.value;
}

/**
 * Checks the text through the page's own action; the answer's one-time flash holds what checking found, and one
 * answered for older text is dropped.
 */
function check(): Promise<void> {
    const source = text();
    const commands = Object.fromEntries(draft.value.commands.map((command) => [command.key, {
        executable: command.executable,
        arguments: command.arguments,
        directory: command.directory,
        effects: command.effects,
        timeout_seconds: command.timeoutSeconds,
    }]));

    return new Promise((done) => {
        keyedPost(
            props.checkForm.url,
            { profile: draft.value.profile, source, commands },
            crypto.randomUUID(),
            {
                onAccepted: (flash) => {
                    const checked = flash.checkedDraft as ProfileDraftData | undefined;

                    if (checked === undefined || source !== text()) {
                        return;
                    }

                    if (checked.catalogueDigest !== data.value.language.catalogueDigest) {
                        notice.value = "The script language changed; reload the page to edit with it. Your text stays.";
                    }

                    draft.value = { ...checked, source };
                    isChecked.value = true;
                },
                onRefused: () => undefined,
                onUncertain: () => undefined,
                onFinish: () => done(),
            },
        );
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
        notice.value = "This line also changed in the shared draft. Your text is still here.";
        return;
    }

    const offset = afterRemote ? remote.after.length - remote.before.length : 0;
    showText(received.source.slice(0, edit.from + offset) + edit.after + received.source.slice(edit.to + offset));
}

function receiveSharedDraft(): void {
    const received = props.draft;
    const current = working.value;
    if (isWriting.value || hasConflict.value || text() !== current.source
        || received.workingVersion < current.workingVersion || received.revision < current.revision) {
        return;
    }

    receiveDraft(received, current.source);
}

watch(() => props.draft, receiveSharedDraft);

function scheduleEdit(): void {
    clearTimeout(editTimer);
    editTimer = setTimeout(() => persist(), 500);
}

function persist(onSaved?: () => void): void {
    clearTimeout(editTimer);
    if (isWriting.value || hasConflict.value || isStale.value) {
        return;
    }

    const source = text();
    const current = working.value;
    if (source === current.source) {
        onSaved?.();
        return;
    }

    const change = replacement(current.source, source);
    const intent = pendingEdit ?? {
        key: crypto.randomUUID(),
        source,
        body: { version: current.workingVersion, start: change.byteStart, before: change.before, after: change.after },
    };
    pendingEdit = intent;
    isWriting.value = true;
    let accepted = false;
    keyedPost(props.editForm.url, intent.body, intent.key, {
        onAccepted: (flash) => {
            const edited = flash.editedDraft as ProfileDraftData | undefined;
            if (edited === undefined) {
                notice.value = "The journal did not return the draft. Your text is still here.";
                return;
            }

            accepted = true;
            pendingEdit = undefined;
            receiveDraft(edited, intent.source);
            draft.value = edited;
            isChecked.value = text() === edited.source;
        },
        onRefused: (reason) => {
            pendingEdit = undefined;
            hasConflict.value = props.draft.workingVersion > current.workingVersion;
            notice.value = reason ?? "The edit was refused. Your text is still here.";
        },
        onUncertain: () => (notice.value = "The journal did not answer. Your text is still here."),
        onFinish: () => {
            isWriting.value = false;
            if (!accepted || hasConflict.value) {
                return;
            }

            if (onSaved !== undefined && text() === working.value.source) {
                onSaved();
                return;
            }

            receiveSharedDraft();
            if (text() !== working.value.source) {
                scheduleEdit();
            }
        },
    }, ["script"]);
}

function useSharedDraft(): void {
    const shared = props.draft.workingVersion >= working.value.workingVersion ? props.draft : working.value;
    showText(shared.source);
    working.value = shared;
    draft.value = shared;
    hasConflict.value = false;
    pendingEdit = undefined;
    isChecked.value = true;
    notice.value = "";
}

function save(): void {
    persist(() => {
        isWriting.value = true;
        const workingVersion = working.value.workingVersion;
        const savedRevision = revision.value;
        if (pendingSave?.workingVersion !== workingVersion || pendingSave.savedRevision !== savedRevision) {
            pendingSave = { key: crypto.randomUUID(), workingVersion, savedRevision };
        }
        keyedPost(
            props.saveForm.url,
            { workingVersion, savedRevision },
            pendingSave.key,
            {
                onAccepted: (flash) => {
                    const saved = flash.savedRevision;
                    if (typeof saved === "number") {
                        pendingSave = undefined;
                        working.value = { ...working.value, revision: saved };
                        notice.value = `Saved as revision ${saved}.`;
                    }
                },
                onRefused: (reason) => {
                    pendingSave = undefined;
                    notice.value = reason ?? "The draft was not saved.";
                },
                onUncertain: () => (notice.value = "The journal did not answer. Your text is still here."),
                onFinish: () => {
                    isWriting.value = false;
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
            Prec.highest(EditorView.theme({
                // The editor takes the journal's colours over its own, so it follows the light and dark themes.
                "&": { backgroundColor: "var(--color-bg)", color: "var(--color-text)" },
                ".cm-gutters": { backgroundColor: "var(--color-bg-2)", color: "var(--color-text-3)", border: "none" },
                ".cm-activeLine, .cm-activeLineGutter": { backgroundColor: "var(--color-hover)" },
                ".cm-cursor": { borderLeftColor: "var(--color-text)" },
                ".cm-shared-line": { backgroundColor: "var(--color-hover)" },
            })),
            EditorView.updateListener.of((change) => {
                if (change.docChanged) {
                    editorSource.value = change.state.doc.toString();
                    isChecked.value = false;
                    if (!isApplying) {
                        scheduleEdit();
                    }
                }
            }),
            scriptHighlighting(vocabulary.value),
            autocompletion({ override: [(context) => scriptCompletion(vocabulary.value)(context)] }),
            linter(
                async (view) => {
                    await check();

                    return editorDiagnostics(view.state.doc, draft.value.diagnostics);
                },
                { delay: 400 },
            ),
        ],
    });
});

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
    <div class="grid min-w-0 items-start gap-4 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <section class="flex min-w-0 flex-col gap-3">
        <template v-if="notice !== ''">
            <p class="text-sm text-muted-foreground">{{ notice }}</p>
        </template>
        <div v-if="changedLine !== null" class="flex items-center gap-2 rounded border border-border p-2" role="status">
            <span>Shared draft changed at line {{ changedLine }}.</span>
            <Button @click="selectLine(changedLine)">Show</Button>
            <Button @click="undoSharedEdit">Undo</Button>
        </div>
        <div ref="host" class="rounded border border-border font-mono text-sm" />
        <div class="flex items-center gap-2">
            <Button :disabled="isStale || isWriting || hasConflict" @click="save">{{ saveForm.sendLabel }} {{ revision + 1 }}</Button>
            <Button v-if="hasConflict" @click="useSharedDraft">Use shared draft</Button>
            <template v-if="isChecked">
                <span class="text-sm text-muted-foreground">
                    {{
                        draft.diagnostics.length === 0 ? cleanLabel : `${draft.diagnostics.length} ${problemsLabel}`
                    }}
                </span>
            </template>
        </div>
        </section>
        <Tabs v-model="tab" :tabs="tabs" label="Script">
            <template #check>
                <ScriptFlowchart v-if="draft.flowchart" :flowchart="draft.flowchart" @select-line="selectLine" />
            </template>
            <template #test>
                <ScriptTestPanel
                    :panel="tests"
                    :form="testForm"
                    :working-version="working.workingVersion"
                    :can-run="!isWriting && !hasConflict && !isStale && text() === working.source"
                    :source="text()"
                    @select-line="selectLine"
                />
            </template>
            <template #chat>
                <component
                    :is="chatPanel"
                    v-if="tab === 'chat' && chatPanel !== null"
                    :working-version="working.workingVersion"
                />
            </template>
        </Tabs>
    </div>
</template>
