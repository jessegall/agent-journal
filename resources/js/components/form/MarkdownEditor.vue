<script setup lang="ts">
import { autocompletion } from "@codemirror/autocomplete";
import { syntaxHighlighting } from "@codemirror/language";
import { EditorState } from "@codemirror/state";
import { EditorView, placeholder as emptyText } from "@codemirror/view";
import { minimalSetup } from "codemirror";
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import { editorKeys } from "@shared/editorKeys";
import {
    markdownColors,
    markdownLanguage,
    placeholderCompletion,
    type MarkdownPlaceholder,
} from "@shared/markdownLanguage";

/**
 * A Markdown text in colour, in the shared input look, that offers the placeholders it is given after {{. The save key
 * emits submit.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        placeholders?: MarkdownPlaceholder[];
        placeholder?: string;
        invalid?: boolean;
        label?: string;
    }>(),
    {
        placeholders: () => [],
        placeholder: "",
        invalid: false,
        label: undefined,
    },
);

const emit = defineEmits<{
    submit: [];
}>();

const value = defineModel<string>({ required: true });

const LOOK = EditorView.theme({
    ".cm-scroller": { fontFamily: "inherit", lineHeight: "inherit" },
    ".cm-line": { padding: "0 10px" },
});

// ----------[ State ]----------

const host = ref<HTMLElement | null>(null);
let view: EditorView | null = null;

// ----------[ Watchers ]----------

watch(value, takeOver);

// ----------[ Lifecycle ]----------

onMounted(() => {
    const state = EditorState.create({
        doc: value.value,
        extensions: [
            minimalSetup,
            EditorView.lineWrapping,
            LOOK,
            emptyText(props.placeholder),
            markdownLanguage,
            syntaxHighlighting(markdownColors),
            autocompletion({ override: [placeholderCompletion(props.placeholders)], icons: false }),
            editorKeys(submit),
            EditorView.contentAttributes.of({ "aria-label": props.label ?? "", "aria-invalid": String(props.invalid) }),
            EditorView.updateListener.of((change) => {
                if (change.docChanged) value.value = change.state.doc.toString();
            }),
        ],
    });

    view = new EditorView({ state, parent: host.value! });
});

onBeforeUnmount(() => view?.destroy());

// ----------[ Methods ]----------

function submit(): boolean {
    emit("submit");

    return true;
}

function takeOver(text: string): void {
    if (view === null || view.state.doc.toString() === text) return;

    view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: text } });
}
</script>

<template>
    <div
        ref="host"
        class="input min-h-17.5 overflow-auto p-0 text-field"
        :aria-invalid="invalid || undefined"
        data-markdown-editor
    />
</template>
