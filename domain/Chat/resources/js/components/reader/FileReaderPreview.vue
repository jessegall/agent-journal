<script setup lang="ts">
import { Deferred } from "@inertiajs/vue3";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import { translate } from "@shared/translate";
import FilePreview from "@components/reader/FilePreview.vue";
import type { FilePreviewData } from "@components/reader/FilePreview.vue";

/**
 * The preview of the file, filling the reader below its header and scrolling on its own, with a skeleton while it is read.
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
                    <SkeletonLines :label="translate('chat.frontend.reader.file_reader.loading')" />
                </template>
                <template v-if="preview">
                    <FilePreview :preview="preview" />
                </template>
            </Deferred>
        </div>
    </div>
</template>
