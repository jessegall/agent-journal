<script setup lang="ts">
import { Deferred, router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import FilePreview, { type FilePreviewData } from "@components/reader/FilePreview.vue";
import RecordReader, { type RecordReaderData } from "@components/reader/RecordReader.vue";
import { translate } from "@shared/translate";

/**
 * A file beside the files grid: its name with its actions and a close, its facts, and its preview once it is read.
 * Escape closes it too.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    preview?: FilePreviewData;
    close: { href: string; label: string };
    back?: { href: string; label: string };
}>();

// ----------[ Lifecycle ]----------

onMounted(() => window.addEventListener("keydown", closeOnEscape));
onBeforeUnmount(() => window.removeEventListener("keydown", closeOnEscape));

// ----------[ Methods ]----------

function closeOnEscape(event: KeyboardEvent): void {
    if (event.key !== "Escape" || event.defaultPrevented) return;

    router.visit(props.close.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <RecordReader :reader="reader" :back="back" fills>
        <template #actions>
            <IconButton
                icon="close"
                :label="translate('chat.frontend.reader.file_reader.close')"
                :href="close.href"
                data-file-reader-close
            />
        </template>
        <div class="min-h-0 flex-1 overflow-y-auto border-t border-line bg-bg" data-file-reader-preview>
            <Deferred data="preview">
                <template #fallback>
                    <SkeletonLines :label="translate('chat.frontend.reader.file_reader.loading')" />
                </template>
                <template v-if="preview">
                    <FilePreview :preview="preview" />
                </template>
            </Deferred>
        </div>
    </RecordReader>
</template>
