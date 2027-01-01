<script setup lang="ts">
import { ref } from "vue";
import PreviewBar from "./PreviewBar.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";

/**
 * An image fitted into the pane or shown at its actual size, with its size in pixels once it has loaded.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    src: string;
    name: string;
    startsAtActualSize?: boolean;
}>();

const ZOOMS = [
    { value: "fit", label: translate("core.frontend.reader.image_preview.fit") },
    { value: "actual", label: translate("core.frontend.reader.image_preview.actual_size") },
] as const;

// ----------[ State ]----------

const zoom = ref<"fit" | "actual">(props.startsAtActualSize ? "actual" : "fit");
const pixels = ref("");

// ----------[ Methods ]----------

function readPixels(event: Event): void {
    const image = event.target as HTMLImageElement;

    pixels.value = translate("core.frontend.reader.image_preview.pixels", {
        width: image.naturalWidth,
        height: image.naturalHeight,
    });
}
</script>

<template>
    <div class="flex h-full flex-col" data-image-preview>
        <div
            class="flex min-h-0 flex-1 overflow-auto bg-bg-2 p-6"
            scroll-region
            :class="zoom === 'fit' ? 'items-center justify-center' : 'items-start justify-start'"
        >
            <img
                :src="src"
                :alt="name"
                class="rounded-md shadow-sm"
                :class="zoom === 'fit' ? 'max-h-full max-w-full object-contain' : 'max-w-none'"
                data-image
                @load="readPixels"
            />
        </div>
        <PreviewBar>
            <span class="flex-1 tabular-nums" data-image-pixels>{{ pixels }}</span>
            <SegmentedControl
                v-model="zoom"
                :label="translate('core.frontend.reader.image_preview.zoom')"
                :items="ZOOMS"
            />
        </PreviewBar>
    </div>
</template>
