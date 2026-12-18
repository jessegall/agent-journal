<script setup lang="ts">
import IconText from "@components/text/IconText.vue";
import { computed } from "vue";
import CommandChips from "@components/display/CommandChips.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { toolkitDrag } from "../../exports/toolkitDrag";
import { useImageStack } from "../../exports/useImageStack";
import { translate } from "@shared/translate";
import type { ToolkitEntryListItemData } from "@generated/types/toolkits";

/**
 * A toolkit beside the open image as a card: its grip in the corner and, in one column beside it, its name, what it is,
 * its commands and Add. A free toolkit is dragged onto the image or added with Add; one on the image already, or in the
 * base image, says so and stays put.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: ToolkitEntryListItemData;
}>();

// ----------[ Composables ]----------

const stack = useImageStack();

// ----------[ Computed ]----------

const block = computed(() => props.item.block ?? null);
const isInBase = computed(() => block.value === null);
const isHeld = computed(() => block.value !== null && stack.has(block.value.key));
const isAdded = computed(() => block.value !== null && stack.isAdded(block.value.key));
const isFree = computed(() => !isInBase.value && !isHeld.value);
const freeBlock = computed(() => (isFree.value ? block.value : null));

const isLifted = computed(() => {
    const dragged = toolkitDrag.drag.value?.item;

    return dragged?.isFromImage === false && dragged.block.key === block.value?.key;
});

const heldLabel = computed(() => {
    if (isInBase.value) return translate("toolkits.frontend.image.in_base");

    return isAdded.value ? translate("toolkits.frontend.image.added") : translate("toolkits.frontend.image.held");
});

const look = computed(() => {
    if (isLifted.value) return "border-dashed border-border-2 opacity-45";
    if (!isFree.value) return "cursor-default border-line bg-bg-2";

    return "cursor-grab border-border-2 bg-bg hover:-translate-y-px hover:border-border-3 hover:shadow-pop motion-reduce:hover:translate-y-0";
});

// ----------[ Methods ]----------

function add(): void {
    if (freeBlock.value) stack.add(freeBlock.value);
}

function drag(event: PointerEvent): void {
    if (freeBlock.value) toolkitDrag.start(event, { block: freeBlock.value, isFromImage: false });
}
</script>

<template>
    <div
        class="group/card relative flex min-h-30 touch-pan-y items-stretch gap-2 rounded-card border p-3 transition-[border-color,box-shadow,transform] duration-(--duration-hover) select-none pointer-coarse:cursor-default"
        :class="look"
        :data-toolkit-card="item.key"
        data-toolkit-choice
        @pointerdown="drag"
    >
        <span
            class="grid h-5 w-4 flex-none place-items-center text-text-3 group-hover/card:text-text"
            :class="{ invisible: !isFree }"
            aria-hidden="true"
        >
            <Icon name="grip" :size="14" />
        </span>
        <div class="flex min-w-0 flex-1 flex-col gap-2.5">
            <div class="flex items-start gap-2">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium text-text">{{ item.label }}</p>
                    <p class="mt-px text-small text-text-3">{{ item.summary }}</p>
                </div>
                <template v-if="isFree">
                    <span
                        class="flex-none pt-0.5 text-badge text-text-3 opacity-0 transition-opacity group-hover/card:opacity-100 pointer-coarse:hidden"
                    >
                        {{ translate("toolkits.frontend.image.drag_hint") }}
                    </span>
                </template>
            </div>
            <CommandChips class="flex-1 content-start" :commands="item.commands" />
            <div class="flex min-h-6.5 items-center justify-end gap-2">
                <template v-if="isFree">
                    <SecondaryButton
                        size="small"
                        :aria-label="translate('toolkits.frontend.image.add_named', { name: item.label })"
                        data-toolkit-add
                        @pointerdown.stop
                        @click="add"
                    >
                        <Icon name="plus" :size="12" />
                        {{ translate("toolkits.frontend.image.add") }}
                    </SecondaryButton>
                </template>
                <template v-else>
                    <IconText
                        :icon="isInBase ? 'lock' : 'tick'"
                        :text="heldLabel"
                        :size="14"
                        class="text-small"
                        :class="isAdded ? 'text-tone-work' : 'text-text-3'"
                        data-toolkit-held
                    />
                </template>
            </div>
        </div>
    </div>
</template>
