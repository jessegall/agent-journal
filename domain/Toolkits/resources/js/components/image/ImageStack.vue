<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ImageBase from "./ImageBase.vue";
import ToolkitBlock from "./ToolkitBlock.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { useImageStack } from "../../composables/useImageStack";
import { translate } from "@shared/translate";
import type { ImageBlockData } from "@/generated/types/toolkits";

/**
 * The card of an image: the toolkits from the top down on the base that is always there, those taken out until the image
 * is saved, and on top the place for a new one. A toolkit is dragged onto it, within it, or off it onto the list.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    blocks: readonly ImageBlockData[];
    baseLine: string;
    baseCommands: readonly string[];
}>();

const emit = defineEmits<{
    moved: [key: string];
    add: [];
}>();

// ----------[ Composables ]----------

const stack = useImageStack();

toolkitDrag.onDrop((item, place) => {
    if (place.zone === "list" && item.isFromImage) stack.remove(item.block.key);
    if (place.zone !== "image") return;
    if (item.isFromImage) move(item.block.key, place.index);
    else stack.add(item.block, place.index);
});

// ----------[ Computed ]----------

const isNew = computed(() => toolkitDrag.drag.value?.item.isFromImage === false);

/** The place a drop would land at now; none while nothing is dragged over the card. */
const dropIndex = computed(() => {
    const over = toolkitDrag.drag.value?.over;

    return over?.zone === "image" ? over.index : null;
});

const isOverSlot = computed(() => isNew.value && dropIndex.value === 0);
const isSlotOffered = computed(() => isNew.value && (dropIndex.value === null || isOverSlot.value));

const slotText = computed(() => {
    if (isSlotOffered.value) return translate("toolkits.frontend.image.drop");
    if (props.blocks.length === 0) return translate("toolkits.frontend.image.empty");

    return translate("toolkits.frontend.image.slot");
});

// ----------[ Methods ]----------

function move(key: string, place: number): void {
    stack.move(key, place);
    emit("moved", key);
}

function hasLineBefore(place: number): boolean {
    return dropIndex.value === place && !isOverSlot.value;
}
</script>

<template>
    <div
        class="overflow-hidden rounded-card border bg-bg"
        :class="dropIndex === null ? 'border-border-2' : 'border-tone-work'"
        data-image-stack
    >
        <div class="flex flex-col gap-1.5 p-2">
            <div
                class="flex items-center justify-center rounded-field border border-dashed px-3.5 py-2 text-center text-field text-text-3"
                :class="[
                    blocks.length === 0 ? 'min-h-24' : 'min-h-10',
                    isSlotOffered ? 'border-tone-work' : 'border-border-3',
                    { 'bg-hover': isOverSlot },
                ]"
                data-image-slot
            >
                <span class="@max-2xl:hidden">{{ slotText }}</span>
                <SecondaryButton class="@2xl:hidden" data-add-toolkit @click="emit('add')">
                    {{ translate("toolkits.frontend.image.add_toolkit") }}
                </SecondaryButton>
            </div>
            <template v-for="(block, place) in blocks" :key="block.key">
                <template v-if="hasLineBefore(place)">
                    <div class="h-[3px] rounded-[2px] bg-tone-work" data-drop-line />
                </template>
                <ToolkitBlock
                    :block="block"
                    :place="place"
                    :count="blocks.length"
                    :is-added="stack.isAdded(block.key)"
                    @move="move(block.key, $event)"
                    @remove="stack.remove(block.key)"
                    @renew="stack.renew(block.key, $event)"
                />
            </template>
            <template v-if="blocks.length > 0 && hasLineBefore(blocks.length)">
                <div class="h-[3px] rounded-[2px] bg-tone-work" data-drop-line />
            </template>
            <template v-for="gone in stack.takenOut.value" :key="gone.key">
                <div
                    class="flex items-center gap-2 rounded-field border border-dashed border-border-2 py-1 pr-2 pl-8.5 text-field text-text-3"
                    data-toolkit-taken-out
                >
                    <span class="line-through">{{ gone.name }}</span>
                    <span class="flex-1">{{ translate("toolkits.frontend.image.taken_out") }}</span>
                    <GhostButton size="small" @click="stack.add(gone, blocks.length)">
                        {{ translate("toolkits.frontend.image.put_back") }}
                    </GhostButton>
                </div>
            </template>
        </div>
        <ImageBase :line="baseLine" :commands="baseCommands" />
    </div>
</template>
