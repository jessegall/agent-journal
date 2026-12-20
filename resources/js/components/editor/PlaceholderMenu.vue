<script setup lang="ts">
import type { Editor } from "@tiptap/core";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import SuggestionItem from "./SuggestionItem.vue";
import { useTypedMenu } from "./useTypedMenu";

/**
 * Opens where two braces are typed, with the words the journal fills in for each agent.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editor: Editor;
    placeholders: Record<string, string>;
}>();

const PATTERN = /\{\{\s*([\w.]*)$/;
const WIDTH = 340;

// ----------[ Composables ]----------

const { items, isOpen, point, activeIndex, take } = useTypedMenu(() => props.editor, PATTERN, placeholdersWith, insert);

// ----------[ Methods ]----------

function placeholdersWith(letters: string): string[] {
    return Object.keys(props.placeholders).filter((name) => name.includes(letters));
}

function insert(name: string): void {
    props.editor.chain().focus().insertContent(`{{ ${name} }}`).run();
}
</script>

<template>
    <Popover
        v-model:open="isOpen"
        :label="translate('core.frontend.editor.placeholders')"
        :point="point"
        :width="WIDTH"
        keeps-focus
        closes-on-scroll
    >
        <template v-if="items.length > 0">
            <div role="listbox" class="p-1.5" data-placeholder-menu @mousedown.prevent>
                <template v-for="(name, index) in items" :key="name">
                    <SuggestionItem
                        :label="placeholders[name]"
                        :typed="name"
                        :active="index === activeIndex"
                        @click="take(name)"
                    />
                </template>
            </div>
        </template>
    </Popover>
</template>
