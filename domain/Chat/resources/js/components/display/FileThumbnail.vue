<script setup lang="ts">
import { computed } from "vue";
import CodeLines from "@components/code/CodeLines.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { FilePreviewData, FilePreviewType } from "@generated/types/chat";

/**
 * The small picture of a file on its tile: the image itself, the start of its text or of its code, a page for a PDF, or
 * its extension for any other file.
 */

// ----------[ Types ]----------

type ThumbnailType = "image" | "text" | "code" | "pdf" | "other";

// ----------[ Setup ]----------

const props = defineProps<{
    preview: FilePreviewData;
}>();

const PAGE_LINES = ["w-full", "w-full", "w-4/5", "w-full"];

// ----------[ Computed ]----------

const thumbnailType = computed(() => thumbnailTypeOf(props.preview.type));

// ----------[ Methods ]----------

function thumbnailTypeOf(type: FilePreviewType): ThumbnailType {
    switch (type) {
        case "markdown":
        case "text":
            return "text";
        case "code":
        case "image":
        case "pdf":
            return type;
        default:
            return "other";
    }
}
</script>

<template>
    <SwitchCase :value="thumbnailType">
        <template #image>
            <img
                :src="preview.contentHref ?? undefined"
                alt=""
                loading="lazy"
                class="size-full object-cover"
                data-thumbnail-image
            />
        </template>
        <template #text>
            <p
                class="size-full overflow-hidden bg-bg px-3 py-2.5 text-[8.5px] leading-normal whitespace-pre-wrap text-text-2"
                data-thumbnail-text
                v-text="preview.text"
            />
        </template>
        <template #code>
            <CodeLines
                class="size-full overflow-hidden! px-3 py-2.5 text-[8px] leading-relaxed"
                data-thumbnail-code
                :code="preview.text ?? ''"
                :file-name="preview.name"
            />
        </template>
        <template #pdf>
            <div class="flex size-full justify-center bg-bg-2 pt-2.5" data-thumbnail-pdf>
                <div class="flex w-17.5 flex-col gap-1 bg-bg p-2 shadow-sm">
                    <span class="h-1.5 w-3/5 rounded-xs bg-text" />
                    <template v-for="(width, index) in PAGE_LINES" :key="index">
                        <span class="h-0.75 bg-line" :class="width" />
                    </template>
                </div>
            </div>
        </template>
        <template #other>
            <div class="flex size-full flex-col items-center justify-center gap-1 text-text-3" data-thumbnail-other>
                <Icon name="docs" :size="28" />
                <span class="text-badge font-semibold tracking-wide">{{ preview.extension }}</span>
            </div>
        </template>
    </SwitchCase>
</template>
