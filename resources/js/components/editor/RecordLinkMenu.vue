<script setup lang="ts">
import type { Editor } from "@tiptap/core";
import { computed, watch } from "vue";
import { useSearchResults } from "@/composables/useSearchResults";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuLoadingItems from "@components/menu/MenuLoadingItems.vue";
import MenuNotice from "@components/menu/MenuNotice.vue";
import Popover from "@components/menu/Popover.vue";
import type { SearchResultData } from "@generated/types/core";
import { translate } from "@shared/translate";
import { pathOf } from "@shared/pathOf";
import { useTypedMenu } from "./useTypedMenu";

/**
 * Opens where an @ is typed, finds the record that is meant and puts a link to it in the text.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editor: Editor;
}>();

const PATTERN = /(?:^|\s)@([^@\n]{0,40})$/;
const WIDTH = 340;

// ----------[ Composables ]----------

const { words, results, isLoading, isTooShort, reset } = useSearchResults();
const { letters, isOpen, point, activeIndex, take } = useTypedMenu(() => props.editor, PATTERN, foundRecords, link);

// ----------[ Computed ]----------

const notice = computed(() =>
    isTooShort.value ? translate("core.frontend.editor.records.type") : translate("core.frontend.editor.records.none"),
);

// ----------[ Watchers ]----------

watch(letters, (typed) => (words.value = typed));

watch(isOpen, (opens) => {
    if (!opens) reset();
});

// ----------[ Methods ]----------

function foundRecords(): SearchResultData[] {
    return results.value;
}

function link(record: SearchResultData): void {
    const address = pathOf(record.address);

    props.editor
        .chain()
        .focus()
        .insertContent([
            { type: "text", text: record.title, marks: [{ type: "link", attrs: { href: address } }] },
            { type: "text", text: " " },
        ])
        .run();
}
</script>

<template>
    <Popover
        v-model:open="isOpen"
        :label="translate('core.frontend.editor.records.label')"
        :point="point"
        :width="WIDTH"
        keeps-focus
        closes-on-scroll
    >
        <div role="listbox" class="p-1.5" data-record-link-menu @mousedown.prevent>
            <template v-for="(record, index) in results" :key="record.address">
                <MenuItem option :active="index === activeIndex" @click="take(record)">{{ record.title }}</MenuItem>
            </template>
            <template v-if="results.length === 0">
                <template v-if="isLoading">
                    <MenuLoadingItems :label="translate('core.frontend.editor.records.label')" />
                </template>
                <template v-else><MenuNotice :text="notice" /></template>
            </template>
        </div>
    </Popover>
</template>
