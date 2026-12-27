<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ImageToolkitData } from "@generated/types/toolkits";
import ImageToolkitBlock from "./ImageToolkitBlock.vue";

/**
 * The toolkits of an image as blocks, with a place to drop one from the catalogue, or a button that opens the catalogue
 * where it does not stand beside them.
 */

// ----------[ Setup ]----------

defineProps<{
    toolkits: readonly ImageToolkitData[];
}>();

const emit = defineEmits<{
    add: [key: string];
    remove: [key: string];
    catalogue: [];
}>();

// ----------[ State ]----------

const isOver = ref(false);

// ----------[ Computed ]----------

const dropClass = computed(() => [
    "rounded-card border border-dashed px-3 py-5",
    isOver.value ? "border-border-3 bg-hover" : "border-line",
]);

// ----------[ Methods ]----------

function drop(event: DragEvent): void {
    isOver.value = false;

    const key = event.dataTransfer?.getData("text/plain");

    if (key) emit("add", key);
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <h3 class="text-small font-semibold text-text-2">
            {{ translate("toolkits.frontend.image_editor.toolkits") }}
        </h3>
        <template v-for="toolkit in toolkits" :key="toolkit.key">
            <ImageToolkitBlock :toolkit="toolkit" @remove="emit('remove', $event)" />
        </template>
        <div
            class="hidden items-center justify-center gap-2 @3xl:flex"
            :class="dropClass"
            data-image-drop
            @dragover.prevent="isOver = true"
            @dragleave="isOver = false"
            @drop.prevent="drop"
        >
            <Icon name="plus" :size="14" class="text-text-3" />
            <span class="text-small text-text-3">
                {{ translate("toolkits.frontend.image_editor.drop") }}
            </span>
        </div>
        <div class="@3xl:hidden">
            <SecondaryButton size="small" data-image-add-toolkit @click="emit('catalogue')">
                {{ translate("toolkits.frontend.image_editor.add_toolkit") }}
            </SecondaryButton>
        </div>
    </div>
</template>
