<script setup lang="ts">
import { Editor, EditorContent } from "@tiptap/vue-3";
import { Plugin } from "@tiptap/pm/state";
import { onBeforeUnmount, shallowRef, watch } from "vue";
import { MarkdownText } from "@shared/markdownText";
import { changesBetween } from "@shared/textChanges";
import { TEXT_EXTENSIONS } from "@shared/textExtensions";
import { DiagramDrawings } from "./diagramDrawings";
import { NoteQuotes } from "./noteQuotes";

/**
 * A text that is only read, with what differs from the one before it: added words marked, removed words struck through. It can
 * have the look of a reading page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    before: string;
    after: string;
    isReading?: boolean;
}>();

// ----------[ State ]----------

const editor = shallowRef<Editor>();

// ----------[ Watchers ]----------

watch(() => [props.before, props.after], show, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => editor.value?.destroy());

// ----------[ Methods ]----------

function show(): void {
    const previous = editorOf(props.before);
    const shown = editorOf(props.after);
    const changes = changesBetween(shown.schema.nodeFromJSON(previous.state.doc.toJSON()), shown.state.doc);

    previous.destroy();
    shown.registerPlugin(new Plugin({ props: { decorations: () => changes } }));
    editor.value?.destroy();
    editor.value = shown;
}

function editorOf(text: string): Editor {
    const extensions = [...TEXT_EXTENSIONS, DiagramDrawings];

    if (props.isReading) extensions.push(NoteQuotes);

    const made = new Editor({ extensions, editable: false });

    new MarkdownText(made).open(text);

    return made;
}
</script>

<template>
    <EditorContent :editor="editor" :class="{ 'rich-text editor-text': !isReading }" data-text-changes />
</template>
