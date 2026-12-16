<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { useUnsavedImages } from "../../composables/useImageStack";
import { translate } from "@shared/translate";
import type { ImageCardData } from "@/generated/types/toolkits";

/**
 * The image of one profile as a small card: its toolkits stacked on the base, and its state. It opens the image.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    image: ImageCardData;
}>();

// ----------[ Composables ]----------

const { isUnsaved } = useUnsavedImages();

// ----------[ Computed ]----------

const isOver = computed(() => toolkitDrag.drag.value?.over?.element.dataset.imageCard === props.image.profileId);

const state = computed(() => {
    if (!isUnsaved(props.image.profileId)) return props.image.state;

    return { label: translate("toolkits.frontend.image.unsaved"), tone: "warn" as const };
});
</script>

<template>
    <Link
        :href="image.href"
        :aria-label="image.description"
        class="flex flex-col @2xl:min-h-37 overflow-hidden rounded-card border focus-visible:ring-2 focus-visible:ring-focus focus-visible:outline-none"
        :class="isOver ? 'border-tone-work bg-bg-2' : 'border-border-2 bg-bg hover:border-border-3'"
        :data-image-card="image.profileId"
    >
        <span class="flex items-center gap-2 px-3 pt-2.5">
            <span class="min-w-0 flex-1 truncate font-medium text-text">{{ image.name }}</span>
            <StateBadge v-bind="state" />
        </span>
        <span class="flex flex-1 flex-col justify-end gap-1 px-2 pt-3 pb-1">
            <template v-for="toolkit in image.toolkits" :key="toolkit">
                <span class="truncate rounded-button border border-border-2 bg-raised px-2.5 py-1 text-small text-text">
                    {{ toolkit }}
                </span>
            </template>
            <template v-if="image.toolkits.length === 0">
                <span class="px-2.5 py-1 text-small text-text-3">{{ image.bareLine }}</span>
            </template>
        </span>
        <span class="bg-chip px-4.5 py-2 text-small text-text-2">{{ image.baseLine }}</span>
    </Link>
</template>
