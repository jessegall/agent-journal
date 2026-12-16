<script setup lang="ts">
import { computed, ref } from "vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import SearchField from "@components/form/SearchField.vue";
import { translate } from "@shared/translate";
import ToolkitListMark from "../list/ToolkitListMark.vue";
import type { ToolkitAdditionsData, ToolkitEntryListItemData } from "@/generated/types/toolkits";

/**
 * Every toolkit to add to the open image, with a search, where no list stands beside the image: a sheet on a phone. It
 * stays open, so more than one can be added.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    additions?: ToolkitAdditionsData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const items = computed(() => (props.additions?.items ?? []).filter(matches));

// ----------[ Methods ]----------

function matches(item: ToolkitEntryListItemData): boolean {
    return `${item.label} ${item.line}`.toLowerCase().includes(words.value.trim().toLowerCase());
}
</script>

<template>
    <ReadingDialog
        :title="translate('toolkits.frontend.image.add_toolkit')"
        only="additions"
        transient
        mobile-sheet
        :waiting-text="translate('toolkits.frontend.image.waiting')"
        @close="emit('close')"
    >
        <div class="border-b border-line px-3 py-2">
            <SearchField v-model="words" inset :label="translate('toolkits.frontend.image.search')" />
        </div>
        <ul class="max-h-[60vh] overflow-y-auto" data-toolkit-additions>
            <template v-for="item in items" :key="item.key">
                <li class="flex min-h-13 items-center gap-3 border-b border-line px-4 py-2">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-field text-text">{{ item.label }}</p>
                        <p class="truncate text-small text-text-3">{{ item.line }}</p>
                    </div>
                    <ToolkitListMark :item="item" />
                </li>
            </template>
        </ul>
        <template v-if="items.length === 0">
            <p class="px-4 py-6 text-center text-small text-text-3">
                {{ translate("toolkits.frontend.editor.none", { words }) }}
            </p>
        </template>
    </ReadingDialog>
</template>
