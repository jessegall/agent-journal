<script setup lang="ts">
import { computed, ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ListSearch from "@components/form/ListSearch.vue";
import ListItem from "@components/list/ListItem.vue";
import { translate } from "@shared/translate";
import ToolkitListMark from "../list/ToolkitListMark.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { useImageStack } from "../../composables/useImageStack";
import type { AddableToolkitsData, ImageBlockData, ToolkitEntryListItemData } from "@/generated/types/toolkits";

/**
 * The toolkits to put on the open image, beside it: a search that also finds a command, and a row per toolkit that
 * adds it when clicked or goes where it is dropped. A toolkit dragged off the image onto it is taken out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    addable: AddableToolkitsData;
}>();

// ----------[ State ]----------

const words = ref("");

// ----------[ Composables ]----------

const stack = useImageStack();

// ----------[ Computed ]----------

const items = computed(() => props.addable.items.filter(matches));
const isTakingOut = computed(() => toolkitDrag.drag.value?.item.isFromImage === true);
const isOver = computed(() => toolkitDrag.drag.value?.over?.zone === "chooser");

// ----------[ Methods ]----------

function matches(item: ToolkitEntryListItemData): boolean {
    return `${item.label} ${item.line ?? ""}`.toLowerCase().includes(words.value.trim().toLowerCase());
}

function freeBlockOf(item: ToolkitEntryListItemData): ImageBlockData | null {
    return item.block !== undefined && !stack.has(item.block.key) ? item.block : null;
}

function isFree(item: ToolkitEntryListItemData): boolean {
    return freeBlockOf(item) !== null;
}

function add(item: ToolkitEntryListItemData): void {
    const block = freeBlockOf(item);

    if (block) stack.add(block);
}

function drag(event: PointerEvent, item: ToolkitEntryListItemData): void {
    const block = freeBlockOf(item);

    if (block) toolkitDrag.start(event, { block, isFromImage: false });
}
</script>

<template>
    <section class="relative flex min-h-0 flex-1 flex-col" data-toolkit-chooser>
        <div class="flex flex-none items-center gap-2 border-b border-line py-2 pr-2 pl-4">
            <h2 class="flex-1 text-field font-semibold text-text">{{ addable.title }}</h2>
            <PageActionButton :action="addable.newToolkit" />
        </div>
        <ListSearch v-model="words" :label="translate('toolkits.frontend.image.search')" />
        <div role="list" class="min-h-0 flex-1 overflow-y-auto" data-toolkit-addable>
            <template v-for="item in items" :key="item.key">
                <ListItem
                    role="listitem"
                    variant="two"
                    static
                    :opens="isFree(item)"
                    :class="{ 'touch-none select-none': isFree(item) }"
                    data-toolkit-choice
                    @click="add(item)"
                    @pointerdown="drag($event, item)"
                >
                    <template #title>{{ item.label }}</template>
                    <template #subline>{{ item.line }}</template>
                    <template #trail><ToolkitListMark :item="item" /></template>
                </ListItem>
            </template>
            <template v-if="items.length === 0">
                <p class="px-4 py-6 text-center text-small text-text-3">
                    {{ translate("toolkits.frontend.editor.none", { words }) }}
                </p>
            </template>
        </div>
        <template v-if="isTakingOut">
            <div
                class="pointer-events-none absolute inset-0 z-10 grid place-items-center"
                :class="isOver ? 'bg-sel/85' : 'bg-bg/80'"
                data-take-out-area
            >
                <span class="rounded-field border border-dashed border-border-3 bg-bg px-3.5 py-2 text-field text-text">
                    {{ translate("toolkits.frontend.image.drop_out") }}
                </span>
            </div>
        </template>
    </section>
</template>
