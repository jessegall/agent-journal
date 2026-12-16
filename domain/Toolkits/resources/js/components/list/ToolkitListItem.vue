<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import { translate } from "@shared/translate";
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

const addable = computed(() => (stack.isOpen.value ? props.item.block : undefined));
const isHeld = computed(() => addable.value !== undefined && stack.has(addable.value.key));
const isDraggable = computed(() => props.item.block !== undefined && !isHeld.value);
const isDragged = computed(() => toolkitDrag.drag.value?.item.block.key === props.item.block?.key);
const isAdded = computed(() => addable.value !== undefined && stack.isAdded(addable.value.key));

const heldLabel = computed(() =>
    isAdded.value ? translate("toolkits.frontend.image.added") : translate("toolkits.frontend.image.held"),
);

// ----------[ Methods ]----------

function drag(event: PointerEvent): void {
    if (props.item.block && isDraggable.value)
        toolkitDrag.start(event, { block: props.item.block, isFromImage: false });
}

function add(): void {
    if (addable.value) stack.add(addable.value);
}
</script>

<template>
    <ListPageItem v-bind="$props" :class="{ 'opacity-45': item.block && isDragged }" @pointerdown="drag">
        <template #trail>
            <template v-if="isHeld">
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 text-small"
                    :class="isAdded ? 'text-tone-work' : 'text-text-2'"
                    data-toolkit-held
                >
                    <Icon name="tick" :size="14" />
                    {{ heldLabel }}
                </span>
            </template>
            <template v-else-if="addable">
                <SecondaryButton
                    size="small"
                    :aria-label="translate('toolkits.frontend.image.add_named', { name: item.label })"
                    data-toolkit-add
                    @click.stop.prevent="add"
                >
                    {{ translate("toolkits.frontend.image.add") }}
                </SecondaryButton>
            </template>
            <template v-else>
                <span class="shrink-0 text-small text-text-3" data-toolkit-usage>{{ item.usage }}</span>
            </template>
        </template>
    </ListPageItem>
</template>
