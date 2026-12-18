<script setup lang="ts">
import ImageRepair from "./ImageRepair.vue";
import ImageSteps from "./ImageSteps.vue";
import type { ImageData } from "@/generated/types/toolkits";

/**
 * Where the build of a saved image is, above it: what it means for new agents while it builds or after a toolkit could
 * not be installed, then the steps of the build or what can be done about it.
 */

// ----------[ Setup ]----------

defineProps<{
    image: ImageData;
}>();

defineEmits<{
    restore: [number: number];
}>();
</script>

<template>
    <template v-if="image.statusLine">
        <p
            class="mb-2 text-body"
            :class="image.repair ? 'text-danger' : 'text-text-2'"
            aria-live="polite"
            data-image-status
        >
            {{ image.statusLine }}
        </p>
    </template>
    <template v-if="image.steps">
        <ImageSteps class="mb-3.5" :steps="image.steps" />
    </template>
    <template v-if="image.repair">
        <ImageRepair class="mb-3.5" :repair="image.repair" @restore="$emit('restore', $event)" />
    </template>
</template>
