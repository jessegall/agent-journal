<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import AddToImage from "../image/AddToImage.vue";
import type { ToolkitEntryShowPage } from "@/generated/types/toolkits";

/**
 * A toolkit, a tool or an install step beside the list, with the way to put a toolkit on an image.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<ToolkitEntryShowPage>, "reader" | "position">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" has-page-primary>
        <template #actions>
            <template v-if="position.block">
                <AddToImage :block="position.block" :images="position.images" />
            </template>
        </template>
    </RecordReader>
</template>
