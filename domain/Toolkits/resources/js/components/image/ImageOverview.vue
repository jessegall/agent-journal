<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onMounted } from "vue";
import ImageCard from "./ImageCard.vue";
import ToolkitDragGhost from "./ToolkitDragGhost.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { useImageStack, useLastImage } from "../../composables/useImageStack";
import type { ImageOverviewData } from "@/generated/types/toolkits";

/**
 * Every image as a small card, with the sentence that says what an image is. A toolkit dropped on a card opens that image
 * with the toolkit on it, not saved yet.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    overview: ImageOverviewData;
}>();

// ----------[ Composables ]----------

const stack = useImageStack();
const { forget } = useLastImage();

// ----------[ Lifecycle ]----------

toolkitDrag.onDrop((item, position) => {
    const image = props.overview.images.find((card) => card.profileId === position.element.dataset.imageCard);

    if (position.zone !== "card" || image === undefined) return;

    stack.addOnOpen(image.profileId, item.block);
    router.visit(image.href);
});

onMounted(forget);
</script>

<template>
    <section class="px-6 pt-5 pb-10" data-image-overview>
        <h2 class="text-reader font-semibold text-text">{{ overview.title }}</h2>
        <p class="mt-0.5 max-w-[56ch] text-body text-text-2">
            {{ overview.line }}
            <span class="@max-2xl:hidden">{{ overview.hint }}</span>
            <span class="@2xl:hidden">{{ overview.phoneHint }}</span>
        </p>
        <div class="mt-4.5 grid grid-cols-[repeat(auto-fill,minmax(min(230px,100%),1fr))] gap-4">
            <template v-for="image in overview.images" :key="image.profileId">
                <ImageCard :image="image" />
            </template>
        </div>
        <ToolkitDragGhost />
    </section>
</template>
