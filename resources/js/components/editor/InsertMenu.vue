<script setup lang="ts">
import type { Editor } from "@tiptap/core";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import { DIAGRAM_BLOCK, TEXT_BLOCKS, type TextBlock } from "./textBlocks";
import SuggestionItem from "./SuggestionItem.vue";
import { useTypedMenu } from "./useTypedMenu";

/**
 * Opens where a slash is typed and puts a block in the text. Letters after the slash filter the blocks.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editor: Editor;
    drawsDiagrams?: boolean;
}>();

const PATTERN = /(?:^|\s)\/([^\s/]*)$/;
const WIDTH = 264;
const BLOCKS = props.drawsDiagrams ? [...TEXT_BLOCKS, DIAGRAM_BLOCK] : TEXT_BLOCKS;

// ----------[ Composables ]----------

const { items, isOpen, point, activeIndex, take } = useTypedMenu(() => props.editor, PATTERN, blocksWith, insert);

// ----------[ Methods ]----------

function blocksWith(letters: string): TextBlock[] {
    return BLOCKS.filter((block) => block.label.toLowerCase().includes(letters));
}

function insert(block: TextBlock): void {
    block.insert(props.editor.chain().focus()).run();
}
</script>

<template>
    <Popover
        v-model:open="isOpen"
        :label="translate('core.frontend.editor.blocks.label')"
        :point="point"
        :width="WIDTH"
        keeps-focus
        closes-on-scroll
    >
        <template v-if="items.length > 0">
            <div role="listbox" class="p-1.5" data-insert-menu @mousedown.prevent>
                <template v-for="(block, index) in items" :key="block.key">
                    <SuggestionItem
                        :label="block.label"
                        :typed="block.typed"
                        :active="index === activeIndex"
                        @click="take(block)"
                    />
                </template>
            </div>
        </template>
    </Popover>
</template>
