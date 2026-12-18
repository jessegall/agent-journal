<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ToolkitBlockMenu from "../components/image/ToolkitBlockMenu.vue";
import ToolkitBlockDetails from "../components/image/ToolkitBlockDetails.vue";
import { toolkitDrag } from "./toolkitDrag";
import { translate } from "@shared/translate";
import type { StateTone } from "@/generated/types/core";
import type { ImageBlockData } from "@/generated/types/toolkits";

/**
 * A toolkit on an image: its name, the commands it gives, where its installing is, and a note on what it holds or shares.
 * Its handle moves it with the arrow keys and takes it out with Delete; its menu and its cross do the same by hand.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: ImageBlockData;
    position: number;
    count: number;
    isAdded: boolean;
}>();

const emit = defineEmits<{
    move: [position: number];
    remove: [];
    renew: [version: number];
}>();

// ----------[ Computed ]----------

const mark = computed(() => {
    if (props.isAdded) return { label: translate("toolkits.frontend.image.added"), tone: "busy" as const };

    return props.block.mark;
});

const isDragged = computed(() => {
    const item = toolkitDrag.drag.value?.item;

    return item?.isFromImage === true && item.block.key === props.block.key;
});

const frame = computed(() => {
    if (props.block.isClashing || mark.value?.tone === "danger") return "border-danger";

    return props.isAdded ? "border-tone-work" : "border-border-2";
});

// ----------[ Methods ]----------

function moveByKey(event: KeyboardEvent): void {
    const positions: Record<string, number> = { ArrowUp: props.position - 1, ArrowDown: props.position + 2 };
    const position = positions[event.key];

    if (event.key === "Delete" || event.key === "Backspace") {
        event.preventDefault();
        emit("remove");
    }

    if (position === undefined || position < 0) return;

    event.preventDefault();
    emit("move", position);
}
</script>

<template>
    <div
        class="flex cursor-grab items-start gap-1 rounded-field border bg-raised pt-2 pr-1.5 pb-2.5 pl-1"
        :class="[frame, { 'opacity-35': isDragged }]"
        :data-toolkit-block="block.key"
        @pointerdown="toolkitDrag.start($event, { block, isFromImage: true })"
    >
        <IconButton
            icon="grip"
            size="sm"
            class="cursor-grab touch-none pointer-coarse:size-10"
            :label="translate('toolkits.frontend.image.grip', { name: block.name })"
            :tooltip="false"
            :data-toolkit-grip="block.key"
            @keydown="moveByKey"
        />
        <ToolkitBlockDetails :block="block" :mark="mark" :is-added="isAdded" />
        <template v-if="block.newerVersion">
            <SecondaryButton size="small" data-toolkit-renew @click="emit('renew', block.newerVersion)">
                {{ translate("toolkits.frontend.image.renew") }}
            </SecondaryButton>
        </template>
        <ToolkitBlockMenu
            :name="block.name"
            :href="block.href"
            :is-first="position === 0"
            :is-last="position === count - 1"
            @up="emit('move', position - 1)"
            @down="emit('move', position + 2)"
            @remove="emit('remove')"
        />
        <IconButton
            icon="close"
            size="sm"
            class="pointer-coarse:size-10"
            :label="translate('toolkits.frontend.image.take_out', { name: block.name })"
            data-toolkit-remove
            @click="emit('remove')"
        />
    </div>
</template>
