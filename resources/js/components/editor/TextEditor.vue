<script setup lang="ts">
import { Placeholder } from "@tiptap/extensions";
import { EditorContent, useEditor } from "@tiptap/vue-3";
import { onMounted, useTemplateRef, watch } from "vue";
import { findWords, MarkedWords, markWords } from "@shared/markedWords";
import type { QuotedWords } from "@shared/quotedWords";
import { MarkdownText } from "@shared/markdownText";
import { RecordNames, type RecordNamesByReference } from "@shared/recordNames";
import { TextFiles } from "@shared/textFiles";
import { TEXT_EXTENSIONS } from "@shared/textExtensions";
import { CodeColors } from "@shared/codeColorsExtension";
import CodeText from "@components/text/CodeText.vue";
import EditorToolbar from "./EditorToolbar.vue";
import InsertMenu from "./InsertMenu.vue";
import PlaceholderMenu from "./PlaceholderMenu.vue";
import RecordLinkMenu from "./RecordLinkMenu.vue";
import SelectionToolbar from "./SelectionToolbar.vue";
import TextChanges from "./TextChanges.vue";
import { DiagramDrawings } from "./diagramDrawings";
import { NoteQuotes } from "./noteQuotes";
import { useTextFiles } from "./useTextFiles";

/**
 * One page of text that is read and written in the same place: its title, a quiet line about it and its words. It can
 * have the look of a reading page, for a text that is written where it is read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    titlePlaceholder: string;
    titleLimit?: number | null;
    bodyPlaceholder: string;
    isReadonly?: boolean;
    isTitleFixed?: boolean;
    quoteLabel?: string;
    placeholders?: Record<string, string>;
    recordNames?: RecordNamesByReference;
    filesHref?: string | null;
    previousBody?: string;
    markedWords?: QuotedWords[];
    pointedWords?: string | null;
    isReading?: boolean;
}>();

const emit = defineEmits<{
    quote: [words: QuotedWords];
    files: [line: string | null];
}>();

const title = defineModel<string>("title", { required: true });
const body = defineModel<string>("body", { required: true });

// ----------[ State ]----------

const heading = useTemplateRef<HTMLTextAreaElement>("heading");
const chooser = useTemplateRef<HTMLInputElement>("chooser");
let markdown: MarkdownText | undefined;

// ----------[ Composables ]----------

const editor = useEditor({
    extensions: [
        ...TEXT_EXTENSIONS,
        CodeColors,
        DiagramDrawings,
        ...(props.isReading ? [NoteQuotes] : []),
        MarkedWords,
        RecordNames.configure({ names: () => props.recordNames ?? {} }),
        Placeholder.configure({ placeholder: props.bodyPlaceholder }),
        TextFiles.configure({ choose: () => chooser.value?.click(), add: (files) => addFiles(files) }),
    ],
    editable: !props.isReadonly,
    editorProps: { attributes: { "aria-label": props.bodyPlaceholder, class: "min-h-60 outline-none" } },
    onUpdate: write,
});

const {
    line: filesLine,
    add: addFiles,
    forget: forgetFiles,
} = useTextFiles(
    () => editor.value,
    () => props.filesHref ?? null,
);

// ----------[ Watchers ]----------

watch(body, takeOver);

watch(
    () => props.isReadonly,
    (isReadonly) => editor.value?.setEditable(!isReadonly, false),
);

watch(filesLine, (line) => emit("files", line));
watch(() => [props.markedWords, props.pointedWords], mark);

// ----------[ Lifecycle ]----------

onMounted(open);

// ----------[ Methods ]----------

function open(): void {
    if (!editor.value) return;

    markdown = new MarkdownText(editor.value);
    markdown.open(body.value);
    mark();

    if (title.value === "" && !props.isReadonly) heading.value?.focus();
}

function write(): void {
    body.value = markdown?.write() ?? body.value;
    forgetFiles();
}

function mark(): void {
    if (editor.value) markWords(editor.value, props.markedWords ?? [], props.pointedWords ?? null);
}

function showWords(words: QuotedWords): void {
    const range = editor.value && findWords(editor.value.state.doc, words);

    if (!editor.value || !range) return;

    const { node } = editor.value.view.domAtPos(range.from);
    const element = node instanceof Element ? node : node.parentElement;

    element?.scrollIntoView({ block: "center", behavior: "smooth" });
}

function addChosen(): void {
    addFiles([...(chooser.value?.files ?? [])]);
    if (chooser.value) chooser.value.value = "";
}

function startText(): void {
    if (!editor.value) return;

    editor.value.commands.setTextSelection(0);
    editor.value.view.focus();
}

function takeOver(text: string): void {
    if (markdown?.write() !== text) markdown?.open(text);
}

// ----------[ Exports ]----------

defineExpose({
    showWords,
});
</script>

<template>
    <div class="mx-auto w-full max-w-180 min-w-0" data-text-editor>
        <slot name="above" />
        <textarea
            ref="heading"
            v-model="title"
            rows="1"
            :maxlength="titleLimit ?? undefined"
            :readonly="isReadonly || isTitleFixed"
            :placeholder="titlePlaceholder"
            :aria-label="titlePlaceholder"
            class="block w-full field-sizing-content resize-none bg-transparent outline-none placeholder:text-text-4"
            :class="isReading ? 'reading-title' : 'text-stat leading-[1.3] font-semibold text-text'"
            data-text-title
            @keydown.enter.prevent="startText"
        />
        <template v-if="$slots.author">
            <div class="mt-2 mb-7 flex flex-wrap items-center gap-2 text-field text-text-3" data-text-author>
                <slot name="author" />
            </div>
        </template>
        <template v-if="previousBody"><TextChanges :before="previousBody" :after="body" /></template>
        <template v-else>
            <CodeText>
                <EditorContent :editor="editor" :class="isReading ? 'reading-text mt-4' : 'rich-text editor-text'" />
            </CodeText>
        </template>
        <template v-if="editor && !isReadonly">
            <InsertMenu :editor="editor" />
            <RecordLinkMenu :editor="editor" />
            <PlaceholderMenu :editor="editor" :placeholders="placeholders ?? {}" />
            <SelectionToolbar :editor="editor" :quote-label="quoteLabel" @quote="emit('quote', $event)">
                <template #offers="chosen">
                    <slot name="offers" v-bind="chosen" />
                </template>
            </SelectionToolbar>
            <EditorToolbar :editor="editor" />
            <input ref="chooser" type="file" multiple hidden data-text-files @change="addChosen" />
        </template>
    </div>
</template>
