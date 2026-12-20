<script setup lang="ts">
import type { Editor } from "@tiptap/core";
import { onBeforeUnmount, onMounted, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/iconShapes";
import { translate } from "@shared/translate";
import { TEXT_BLOCKS } from "./textBlocks";
import { TEXT_MARKS } from "./textMarks";

/**
 * The writing tools over the keyboard of a phone: the blocks to add, or what can be done to the chosen words.
 */

// ----------[ Types ]----------

interface Tool {
    key: string;
    icon: IconName;
    label: string;
    run: () => void;
}

// ----------[ Setup ]----------

const props = defineProps<{
    editor: Editor;
}>();

const BLOCK_ICONS: Record<string, IconName> = {
    heading: "heading",
    bulleted_list: "list",
    checklist: "todos",
    quote: "quote",
    file: "image",
    record: "mention",
};

const BLOCK_TOOLS: Tool[] = TEXT_BLOCKS.filter((block) => block.key in BLOCK_ICONS).map((block) => ({
    key: block.key,
    icon: BLOCK_ICONS[block.key],
    label: block.label,
    run: () => block.insert(props.editor.chain().focus()).run(),
}));

const MARK_TOOLS: Tool[] = TEXT_MARKS.map((mark) => ({
    key: mark.name,
    icon: mark.icon,
    label: mark.label,
    run: () => props.editor.chain().focus().toggleMark(mark.name).run(),
}));

// ----------[ State ]----------

const isTyping = ref(false);
const hasWords = ref(false);
const aboveKeyboard = ref("0px");

// ----------[ Lifecycle ]----------

onMounted(() => {
    props.editor.on("focus", start);
    props.editor.on("blur", stop);
    props.editor.on("selectionUpdate", readWords);
    window.visualViewport?.addEventListener("resize", follow);
    window.visualViewport?.addEventListener("scroll", follow);
});

onBeforeUnmount(() => {
    window.visualViewport?.removeEventListener("resize", follow);
    window.visualViewport?.removeEventListener("scroll", follow);

    if (props.editor.isDestroyed) return;

    props.editor.off("focus", start);
    props.editor.off("blur", stop);
    props.editor.off("selectionUpdate", readWords);
});

// ----------[ Methods ]----------

function start(): void {
    isTyping.value = true;
    readWords();
    follow();
}

function stop(): void {
    isTyping.value = false;
}

function readWords(): void {
    hasWords.value = !props.editor.state.selection.empty;
}

function follow(): void {
    const viewport = window.visualViewport;

    if (viewport) aboveKeyboard.value = `${Math.max(0, window.innerHeight - viewport.height - viewport.offsetTop)}px`;
}
</script>

<template>
    <template v-if="isTyping">
        <div
            role="toolbar"
            :aria-label="translate('core.frontend.editor.blocks.label')"
            class="fixed inset-x-0 z-(--z-strip) hidden items-center gap-1 border-t border-line bg-bg px-2 py-1 max-[760px]:flex"
            :style="{ bottom: aboveKeyboard }"
            data-editor-toolbar
            @pointerdown.prevent
        >
            <template v-for="tool in hasWords ? MARK_TOOLS : BLOCK_TOOLS" :key="tool.key">
                <IconButton :icon="tool.icon" size="lg" :label="tool.label" :tooltip="false" @click="tool.run" />
            </template>
        </div>
    </template>
</template>
