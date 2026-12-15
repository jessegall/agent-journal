<script setup lang="ts">
import { Deferred } from "@inertiajs/vue3";
import LoadingFade from "@components/feedback/LoadingFade.vue";
import FilePreview from "@components/reader/FilePreview.vue";
import type { FilePreviewData } from "@components/reader/FilePreview.vue";

/**
 * The preview of the file, filling the reader below its header and scrolling on its own, with a spinner while it is read.
 */

// ----------[ Setup ]----------

defineProps<{
    preview?: FilePreviewData;
}>();
</script>

<template>
    <div class="relative min-h-0 flex-1" data-file-reader-preview>
        <div class="absolute inset-0 overflow-y-auto">
            <Deferred data="preview">
                <template #fallback>
                    <LoadingFade :loading="true" />
                </template>
                <template v-if="preview">
                    <FilePreview :preview="preview" />
                </template>
            </Deferred>
        </div>
    </div>
</template>
