<script setup lang="ts">
import { useResizeObserver } from "@vueuse/core";
import { ref, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import type { ArtifactPreviewData } from "@generated/types/artifacts";
import ScreenPreview from "./ScreenPreview.vue";

/**
 * Screens in one line that slides sideways, with an arrow at each end that has more; the arrow keys slide it too.
 */

// ----------[ Setup ]----------

defineProps<{
    screens: ArtifactPreviewData[];
}>();

const STEP_SHARE = 0.75;

// ----------[ State ]----------

const hasBefore = ref(false);
const hasAfter = ref(false);
const strip = useTemplateRef<HTMLElement>("strip");
const line = useTemplateRef<HTMLElement>("line");

// ----------[ Lifecycle ]----------

useResizeObserver([strip, line], measure);

// ----------[ Methods ]----------

function measure(): void {
    const element = strip.value;

    if (!element) return;

    hasBefore.value = element.scrollLeft > 1;
    hasAfter.value = element.scrollWidth - element.clientWidth - element.scrollLeft > 1;
}

function slide(direction: -1 | 1): void {
    const element = strip.value;

    element?.scrollBy({ left: direction * element.clientWidth * STEP_SHARE });
}
</script>

<template>
    <div class="relative">
        <div
            ref="strip"
            tabindex="0"
            class="overflow-x-auto rounded-field [scrollbar-width:none] focus-visible:outline-2 focus-visible:outline-focus motion-safe:scroll-smooth"
            data-screen-strip
            @scroll.passive="measure"
            @keydown.left.self.prevent="slide(-1)"
            @keydown.right.self.prevent="slide(1)"
        >
            <div ref="line" class="flex w-max gap-2">
                <template v-for="screen in screens" :key="screen.href">
                    <ScreenPreview :screen="screen" />
                </template>
            </div>
        </div>
        <template v-if="hasBefore">
            <div class="absolute top-21.5 left-1 rounded-control border border-border-1 bg-bg max-sm:top-16.5">
                <IconButton
                    icon="chevron"
                    class="rotate-180"
                    :label="translate('artifacts.frontend.previews.previous')"
                    :tooltip="false"
                    data-previews-previous
                    @click="slide(-1)"
                />
            </div>
        </template>
        <template v-if="hasAfter">
            <div class="absolute top-21.5 right-1 rounded-control border border-border-1 bg-bg max-sm:top-16.5">
                <IconButton
                    icon="chevron"
                    :label="translate('artifacts.frontend.previews.next')"
                    :tooltip="false"
                    data-previews-next
                    @click="slide(1)"
                />
            </div>
        </template>
    </div>
</template>
