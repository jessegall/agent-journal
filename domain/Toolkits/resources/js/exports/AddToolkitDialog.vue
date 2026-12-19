<script setup lang="ts">
import ListSearch from "@components/form/ListSearch.vue";
import ListItem from "@components/list/ListItem.vue";
import { computed, ref } from "vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import { translate } from "@shared/translate";
import ToolkitListMark from "../components/list/ToolkitListMark.vue";
import { emptyListLine } from "./emptyListLine";
import type { AddableToolkitsData, ToolkitEntryListItemData } from "@generated/types/toolkits";

/**
 * Every toolkit to add to the open image, with a search, where no list stands beside the image: a sheet on a phone. It
 * stays open, so more than one can be added.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    addable?: AddableToolkitsData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const items = computed(() => (props.addable?.items ?? []).filter(matches));

// ----------[ Methods ]----------

function matches(item: ToolkitEntryListItemData): boolean {
    return `${item.label} ${item.line}`.toLowerCase().includes(words.value.trim().toLowerCase());
}
</script>

<template>
    <ReadingDialog
        :title="translate('toolkits.frontend.image.add_toolkit')"
        only="addable"
        transient
        mobile-sheet
        :waiting-text="translate('toolkits.frontend.image.waiting')"
        @close="emit('close')"
    >
        <ListSearch v-model="words" :label="translate('toolkits.frontend.image.search')" />
        <div role="list" class="max-h-[60vh] overflow-y-auto" data-toolkit-addable>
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
    </ReadingDialog>
</template>
