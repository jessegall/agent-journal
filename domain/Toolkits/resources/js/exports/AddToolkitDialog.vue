<script setup lang="ts">
import ListSearch from "@components/form/ListSearch.vue";
import ListItem from "@components/list/ListItem.vue";
import { computed, ref } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import { translate } from "@shared/translate";
import ToolkitListMark from "../components/list/ToolkitListMark.vue";
import { emptyListLine } from "./emptyListLine";
import { toolkitHasWords } from "./toolkitHasWords";
import type { AddableToolkitsData, ToolkitEntryListItemData } from "@generated/types/toolkits";

/**
 * Every toolkit to add to the open image, with a search, where no list stands beside the image: a sheet on a phone. It
 * stays open, so more than one can be added.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    addable: AddableToolkitsData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const items = computed(() => props.addable.items.filter(hasWords));

// ----------[ Methods ]----------

function hasWords(item: ToolkitEntryListItemData): boolean {
    return toolkitHasWords(item, words.value);
}
</script>

<template>
    <Dialog :title="translate('toolkits.frontend.image.add_toolkit')" body-height="middle" open @close="emit('close')">
        <ListSearch v-model="words" :label="translate('toolkits.frontend.image.search')" />
        <div role="list" data-toolkit-addable>
            <template v-for="item in items" :key="item.key">
                <ListItem role="listitem" variant="two" static>
                    <template #title>{{ item.label }}</template>
                    <template #subline>{{ item.line }}</template>
                    <template #trail><ToolkitListMark :item="item" /></template>
                </ListItem>
            </template>
        </div>
        <template v-if="items.length === 0">
            <p class="px-4 py-6 text-center text-small text-text-3">
                {{ emptyListLine(words) }}
            </p>
        </template>
    </Dialog>
</template>
