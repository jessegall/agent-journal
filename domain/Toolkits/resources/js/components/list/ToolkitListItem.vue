<script setup lang="ts">
import { computed } from "vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import ToolkitListMark from "./ToolkitListMark.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { useImageStack } from "../../composables/useImageStack";
import type { ToolkitEntryListItemData } from "@/generated/types/toolkits";

/**
 * A toolkit or a tool in the list. At the end of its row stands in how many images it is; while an image is open, a
 * toolkit can be added to it there or dragged onto it, or says that the image has it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: ToolkitEntryListItemData;
    selected?: boolean;
}>();

// ----------[ Composables ]----------

const stack = useImageStack();

// ----------[ Computed ]----------

const isDraggable = computed(() => props.item.block !== undefined && !stack.has(props.item.block.key));
const isDragged = computed(() => toolkitDrag.drag.value?.item.block.key === props.item.block?.key);

// ----------[ Methods ]----------

function drag(event: PointerEvent): void {
    if (props.item.block && isDraggable.value)
        toolkitDrag.start(event, { block: props.item.block, isFromImage: false });
}
</script>

<template>
    <ListPageItem v-bind="$props" :class="{ 'opacity-45': item.block && isDragged }" @pointerdown="drag">
        <template #trail>
            <ToolkitListMark :item="item" />
        </template>
    </ListPageItem>
</template>
