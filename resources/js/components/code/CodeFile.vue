<script setup lang="ts">
import { syntaxHighlighting } from "@codemirror/language";
import { Compartment, EditorSelection, EditorState, type Extension } from "@codemirror/state";
import { EditorView, highlightSpecialChars, type ViewUpdate } from "@codemirror/view";
import { classHighlighter } from "@lezer/highlight";
import { basicSetup } from "codemirror";
import { onBeforeUnmount, onMounted, shallowRef, useTemplateRef, watch } from "vue";
import { languageNamed, languageOfFile } from "@shared/codeColors";
import { differenceOf } from "@shared/textDifference";
import { TURNING_SIGNS } from "@shared/turningSigns";
import { useChosenWords } from "@shared/useChosenWords";
import type { ChosenCode, CodePlace } from "./codePlace";
import { fileLooks } from "./fileLooks";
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
}>();

defineSlots<{
    chosen?: (props: ChosenCode) => unknown;
}>();

const emit = defineEmits<{
    ready: [view: EditorView];
    change: [text: string];
    place: [place: CodePlace];
}>();

// ----------[ State ]----------

const colours = new Compartment();
const looksOfLines = new Compartment();
const typing = new Compartment();
const wrapping = new Compartment();
const host = useTemplateRef<HTMLElement>("host");
const view = shallowRef<EditorView | null>(null);
const chosenCode = shallowRef<ChosenCode | null>(null);

// ----------[ Composables ]----------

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

// ----------[ Lifecycle ]----------

onMounted(() => {
    const state = EditorState.create({
        doc: props.code,
        extensions: [
            props.extensions ?? [],
            basicSetup,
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
    emit("ready", view.value);
    void colour();
    showFocus();
});

onBeforeUnmount(() => {
    view.value?.destroy();
    view.value = null;
});

// ----------[ Methods ]----------

function looksExtension(): Extension {
    return props.looks === undefined ? [] : fileLooks(props.looks);
}

function typingExtension(): Extension {
    const label = props.label ?? props.fileName ?? "";

    return props.isEditable
        ? EditorView.contentAttributes.of({ "aria-label": label })
        : [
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

    if (name === (props.language ?? languageOfFile(props.fileName ?? ""))) change(colours, language ?? []);
}

function takeText(text: string): void {
    const before = view.value?.state.doc.toString();

    if (before !== undefined && before !== text) view.value?.dispatch({ changes: differenceOf(before, text) });
}

function showFocus(): void {
    const shown = view.value;
    const line = props.focusLine;

    if (shown === null || line == null || line < 1 || line > shown.state.doc.lines) return;

    const { from } = shown.state.doc.line(line);

    shown.dispatch({
        selection: EditorSelection.cursor(from),
        effects: EditorView.scrollIntoView(from, { y: "center" }),
    });
}

function follow(update: ViewUpdate): void {
    if (update.docChanged) emit("change", update.state.doc.toString());

    if (!update.docChanged && !update.selectionSet) return;

    const { head } = update.state.selection.main;
    const line = update.state.doc.lineAt(head);

    emit("place", { line: line.number, column: head - line.from + 1 });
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
    <div ref="host" class="code-file" data-native-menu data-code-file>
        <template v-if="chosenCode"><slot name="chosen" v-bind="chosenCode" /></template>
    </div>
</template>
