<script setup lang="ts">
import { hasCommandKey } from "@shared/hasCommandKey";
import { foldedRanges, syntaxHighlighting } from "@codemirror/language";
import { Compartment, EditorSelection, EditorState, type Extension } from "@codemirror/state";
import { EditorView, highlightSpecialChars, type ViewUpdate } from "@codemirror/view";
import { classHighlighter } from "@lezer/highlight";
import { onBeforeUnmount, onMounted, shallowRef, useTemplateRef, watch } from "vue";
import { languageNamed, languageOfFile } from "@shared/codeColors";
import { differenceOf } from "@shared/textDifference";
import { TURNING_SIGNS } from "@shared/turningSigns";
import { useChosenWords } from "@shared/useChosenWords";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import { codeFind, type OpenFind } from "./codeFind";
import { foldImports, foldsOfLanguage, looksThroughFolds, openLines } from "./codeFolds";
import type { ChosenCode, CodeLookup, CodePlace } from "./codePlace";
import { codeSetup } from "./codeSetup";
import { fileLooks } from "./fileLooks";
import FindBar from "./FindBar.vue";
import { keepFolds, restoreFolds } from "./keptFolds";
import type { LineLook } from "./lineLook";

/**
 * A whole file of code under CodeLines, which draws only the lines in view: to read, or to type in. Only CodeLines uses
 * it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    code: string;
    language?: string | null;
    fileName?: string;
    looks?: ReadonlyMap<number, LineLook>;
    focusLine?: number | null;
    isWrapped?: boolean;
    isEditable?: boolean;
    label?: string;
    extensions?: Extension;
    foldsKey?: string;
}>();

defineSlots<{
    chosen?: (props: ChosenCode) => unknown;
}>();

const emit = defineEmits<{
    ready: [view: EditorView];
    change: [text: string];
    place: [place: CodePlace];
    count: [line: number];
    lookup: [asked: CodeLookup];
}>();

// ----------[ State ]----------

const colours = new Compartment();
const looksOfLines = new Compartment();
const typing = new Compartment();
const wrapping = new Compartment();
const host = useTemplateRef<HTMLElement>("host");
const view = shallowRef<EditorView | null>(null);
const chosenCode = shallowRef<ChosenCode | null>(null);
const finding = shallowRef<OpenFind | null>(null);
const tapped = shallowRef<{ first: number; last: number; isOneTap: boolean } | null>(null);
let areFoldsSettled = false;

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);
const { chosen, letGo } = useChosenWords((range) => (host.value?.contains(range.startContainer) ? host.value : null));

// ----------[ Watchers ]----------

watch(() => props.code, takeText);
watch(() => [props.language, props.fileName], colour);
watch(() => props.focusLine, showFocus);

watch(
    () => props.looks,
    () => change(looksOfLines, looksExtension()),
);

watch(
    () => [props.isEditable, props.label],
    () => change(typing, typingExtension()),
);

watch(
    () => props.isWrapped,
    () => change(wrapping, wrappingExtension()),
);

watch(chosen, readChosen);
watch([isPhone, tapped], () => change(looksOfLines, looksExtension()));

watch(
    () => props.code,
    () => tapped.value && letGoTapped(),
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    const state = EditorState.create({
        doc: props.code,
        extensions: [
            props.extensions ?? [],
            codeSetup,
            highlightSpecialChars({ addSpecialChars: TURNING_SIGNS }),
            syntaxHighlighting(classHighlighter),
            colours.of([]),
            looksOfLines.of(looksExtension()),
            typing.of(typingExtension()),
            wrapping.of(wrappingExtension()),
            EditorView.updateListener.of(follow),
        ],
    });

    view.value = new EditorView({ state, parent: host.value! });
    areFoldsSettled = props.foldsKey !== undefined && restoreFolds(props.foldsKey, view.value);
    emit("ready", view.value);
    void colour();
    showFocus();
});

onBeforeUnmount(() => {
    if (view.value && areFoldsSettled && props.foldsKey !== undefined) keepFolds(props.foldsKey, view.value);

    view.value?.destroy();
    view.value = null;
});

// ----------[ Methods ]----------

function looksExtension(): Extension {
    const drawn = new Map(props.looks);

    for (let line = tapped.value?.first ?? 1; line <= (tapped.value?.last ?? 0); line++) {
        drawn.set(line, { ...drawn.get(line), tone: "selected" });
    }

    const shown = view.value ? looksThroughFolds(view.value.state, drawn, isPhone.value) : drawn;

    return fileLooks(shown, isPhone.value);
}

function typingExtension(): Extension {
    const label = props.label ?? props.fileName ?? "";

    return props.isEditable
        ? EditorView.contentAttributes.of({ "aria-label": label })
        : [
              codeFind(finding),
              EditorState.readOnly.of(true),
              EditorView.editable.of(false),
              EditorView.contentAttributes.of({ "aria-label": label, tabindex: "0" }),
          ];
}

function wrappingExtension(): Extension {
    return props.isWrapped ? EditorView.lineWrapping : [];
}

function change(part: Compartment, extension: Extension): void {
    view.value?.dispatch({ effects: part.reconfigure(extension) });
}

async function colour(): Promise<void> {
    const name = props.language ?? languageOfFile(props.fileName ?? "");
    const language = await languageNamed(name);

    if (name !== (props.language ?? languageOfFile(props.fileName ?? ""))) return;

    change(colours, [language ?? [], foldsOfLanguage(name)]);
    foldAtOpen(name);
}

function foldAtOpen(name: string): void {
    const shown = view.value;

    if (shown === null || areFoldsSettled || props.foldsKey === undefined) return;

    areFoldsSettled = true;
    foldImports(shown, name);

    if (props.focusLine != null) openLines(shown, props.focusLine);
}

function takeText(text: string): void {
    const before = view.value?.state.doc.toString();

    if (before !== undefined && before !== text) view.value?.dispatch({ changes: differenceOf(before, text) });
}

function showFocus(): void {
    const shown = view.value;
    const line = props.focusLine;

    if (shown === null || line == null || line < 1 || line > shown.state.doc.lines) return;

    openLines(shown, line);

    const { from } = shown.state.doc.line(line);

    shown.dispatch({
        selection: EditorSelection.cursor(from),
        effects: EditorView.scrollIntoView(from, { y: "center" }),
    });
}

function follow(update: ViewUpdate): void {
    if (foldedRanges(update.startState) !== foldedRanges(update.state)) {
        change(looksOfLines, looksExtension());
    }

    if (update.docChanged) emit("change", update.state.doc.toString());

    if (!update.docChanged && !update.selectionSet) return;

    const { head } = update.state.selection.main;
    const line = update.state.doc.lineAt(head);

    emit("place", { line: line.number, column: head - line.from + 1 });
}

function press(event: MouseEvent): void {
    const target = event.target as HTMLElement;
    const counted = target.closest<HTMLElement>("[data-line-count]")?.dataset.lineCount;

    if (counted !== undefined) return emit("count", Number(counted));

    if (hasCommandKey(event) && target.closest(".cm-content")) return lookUp(event);

    if (isPhone.value && target.closest(".cm-lineNumbers")) tapLine(event.clientY);
}

function lookUp({ clientX, clientY }: MouseEvent): void {
    const shown = view.value;
    const at = shown?.posAtCoords({ x: clientX, y: clientY }) ?? null;

    if (shown === null || at === null) return;

    const line = shown.state.doc.lineAt(at);

    emit("lookup", { line: line.number, column: at - line.from + 1, x: clientX, y: clientY });
}

function tapLine(clientY: number): void {
    const shown = view.value;

    if (shown === null) return;

    const block = shown.lineBlockAtHeight(clientY - shown.documentTop);
    const first = shown.state.doc.lineAt(block.from).number;
    const last = shown.state.doc.lineAt(block.to).number;
    const before = tapped.value;

    if (before === null || !before.isOneTap) tapped.value = { first, last, isOneTap: true };
    else if (before.first === first) tapped.value = null;
    else tapped.value = { first: Math.min(before.first, first), last: Math.max(before.last, last), isOneTap: false };

    chooseTapped();
}

function chooseTapped(): void {
    const shown = view.value;
    const lines = tapped.value;

    if (shown === null || lines === null || host.value === null) {
        chosenCode.value = null;

        return;
    }

    const { from } = shown.state.doc.line(lines.first);
    const { to } = shown.state.doc.line(lines.last);
    const range = document.createRange();
    const start = shown.domAtPos(from);
    const end = shown.domAtPos(to);

    range.setStart(start.node, start.offset);
    range.setEnd(end.node, end.offset);

    chosenCode.value = {
        range,
        frame: host.value,
        firstLine: lines.first,
        lastLine: lines.last,
        text: shown.state.sliceDoc(from, to),
        letGo: letGoTapped,
    };
}

function letGoTapped(): void {
    tapped.value = null;
    chosenCode.value = null;
}

function readChosen(range: Range | null): void {
    const state = view.value?.state;
    const selection = state?.selection.main;

    if (range === null || state === undefined || selection === undefined || selection.empty || host.value === null) {
        chosenCode.value = null;

        return;
    }

    chosenCode.value = {
        range,
        frame: host.value,
        firstLine: state.doc.lineAt(selection.from).number,
        lastLine: state.doc.lineAt(selection.to).number,
        text: state.sliceDoc(selection.from, selection.to),
        letGo,
    };
}

// ----------[ Exports ]----------

defineExpose({
    showFocus,
});
</script>

<template>
    <div ref="host" class="code-file" data-native-menu data-code-file @click="press">
        <template v-if="chosenCode"><slot name="chosen" v-bind="chosenCode" /></template>
        <template v-if="finding">
            <Teleport :to="finding.dom"><FindBar :open="finding" /></Teleport>
        </template>
    </div>
</template>
