<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import ImageDropSlot from "./ImageDropSlot.vue";
import ToolkitBlock from "../../../../../Toolkits/resources/js/exports/ToolkitBlock.vue";
import { draggedOn, toolkitDrag } from "../../../../../Toolkits/resources/js/exports/toolkitDrag";
import { useImageStack } from "../../../../../Toolkits/resources/js/exports/useImageStack";
import { translate } from "@shared/translate";
import type { ImageBlockData } from "../../../../../Toolkits/resources/js/exports/types";

/**
 * The toolkits on an image with how many commands they give: the place for a new one on top, the toolkits from the top
 * down, those taken out until the image is saved, and the base that is always there. A toolkit is dragged onto it,
 * within it, or off it onto the toolkits beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    blocks: readonly ImageBlockData[];
}>();

const emit = defineEmits<{
    moved: [key: string];
    add: [];
}>();

// ----------[ Composables ]----------

const stack = useImageStack();

// ----------[ Computed ]----------

const added = computed(draggedOn);

const dropIndex = computed(() => {
    const over = toolkitDrag.drag.value?.over;

    return over?.zone === "image" ? over.index : null;
});

const count = computed(() => countLine(props.blocks));

// ----------[ Lifecycle ]----------

toolkitDrag.onDrop((item, position) => {
    if (position.zone === "chooser" && item.isFromImage) stack.remove(item.block.key);
    if (position.zone !== "image") return;
    if (item.isFromImage) move(item.block.key, position.index);
    else stack.add(item.block, position.index);
});

// ----------[ Methods ]----------

function move(key: string, position: number): void {
    stack.move(key, position);
    emit("moved", key);
}

function hasLineBefore(position: number): boolean {
    return dropIndex.value === position && !(added.value !== null && position === 0);
}

function countLine(blocks: readonly ImageBlockData[]): string {
    if (blocks.length === 0) return translate("toolkits.frontend.image.base_only");

    const commands = new Set(blocks.flatMap((block) => block.commands.map((command) => command.name)));

    const toolkits =
        blocks.length === 1
            ? translate("toolkits.frontend.image.one_toolkit")
            : translate("toolkits.frontend.image.toolkits", { count: blocks.length });

    const named =
        commands.size === 1
            ? translate("toolkits.frontend.image.one_command")
            : translate("toolkits.frontend.image.commands", { count: commands.size });

    return translate("toolkits.frontend.image.stack_count", { toolkits, commands: named });
}
</script>

<template>
    <section>
        <div class="mb-2 flex items-baseline gap-2">
            <h2 class="text-body font-semibold text-text">{{ translate("toolkits.frontend.image.on_image") }}</h2>
            <span class="text-small text-text-3" data-image-count>{{ count }}</span>
        </div>
        <div
            class="overflow-hidden rounded-card border bg-bg transition-[border-color,box-shadow] duration-(--duration-hover)"
            :class="[
                dropIndex === null ? 'border-border-2' : 'border-tone-work',
                { 'ring-3 ring-tone-work/12': added },
            ]"
            data-image-stack
        >
            <div class="flex flex-col gap-2 p-2.5">
                <ImageDropSlot :is-empty="blocks.length === 0" @add="emit('add')" />
                <template v-for="(block, position) in blocks" :key="block.key">
                    <template v-if="hasLineBefore(position)">
                        <div class="h-[3px] rounded-[2px] bg-tone-work" data-drop-line />
                    </template>
                    <ToolkitBlock
                        :block="block"
                        :position="position"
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
                        class="flex min-h-9 items-center gap-2 rounded-field border border-dashed border-border-2 py-1 pr-2 pl-9 text-field text-text-3"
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
            <slot />
        </div>
    </section>
</template>
