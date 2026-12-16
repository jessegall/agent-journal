<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import AddToImage from "../image/AddToImage.vue";
import type { ToolkitEntryShowPage } from "@/generated/types/toolkits";

/**
 * A toolkit, a tool or an install step beside the list, with the way to put a toolkit on an image.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<ToolkitEntryShowPage>, "reader" | "placement">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" has-page-primary>
        <template #actions>
            <template v-if="placement.block">
                <AddToImage :block="placement.block" :images="placement.images" />
            </template>
        </template>
    </RecordReader>
</template>
