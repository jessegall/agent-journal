<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { translate } from "@shared/translate";
import type { ImageToolkitData } from "@generated/types/toolkits";

/**
 * One toolkit of the catalogue: its name and commands, opening to its tools' Dockerfile lines, dragged onto the image or
 * added with Add; one the image holds says Added.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    toolkit: ImageToolkitData;
    isAdded: boolean;
}>();

const emit = defineEmits<{
    add: [key: string];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Methods ]----------

function lift(event: DragEvent): void {
    event.dataTransfer?.setData("text/plain", props.toolkit.key);
}
</script>

<template>
    <div
        class="flex flex-col rounded-control px-2 py-1.5 hover:bg-hover"
        :draggable="!isAdded"
        :data-catalogue-toolkit="toolkit.key"
        @dragstart="lift"
    >
        <div class="flex items-center gap-2">
            <BaseButton class="min-w-0 flex-1 text-left" :aria-expanded="isOpen" @click="isOpen = !isOpen">
                <span class="block truncate text-field text-text">{{ toolkit.name }}</span>
                <span class="block truncate text-small text-text-3">{{ toolkit.commands }}</span>
            </BaseButton>
            <template v-if="isAdded">
                <span class="text-small text-text-3">
                    {{ translate("toolkits.frontend.image_editor.added") }}
                </span>
            </template>
            <template v-else>
                <GhostButton size="small" data-catalogue-add @click="emit('add', props.toolkit.key)">
                    {{ translate("toolkits.frontend.image_editor.add") }}
                </GhostButton>
            </template>
        </div>
        <template v-if="isOpen">
            <div class="flex flex-col gap-2 pt-2">
                <template v-for="tool in toolkit.tools" :key="tool.name">
                    <pre class="overflow-x-auto rounded-control bg-bg-2 px-2 py-1.5 text-small text-text">{{
                        tool.recipe
                    }}</pre>
                </template>
            </div>
        </template>
    </div>
</template>
