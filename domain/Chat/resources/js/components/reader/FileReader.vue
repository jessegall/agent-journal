<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted } from "vue";
import RecordReader, { type RecordReaderData } from "@components/reader/RecordReader.vue";
import type { FilePreviewData } from "@components/reader/FilePreview.vue";
import FileReaderPreview from "./FileReaderPreview.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";

/**
 * A file beside the files grid: its kind and name with its actions and a close, its preview once it is read in the main
 * column and its facts beside it. Escape closes it too.
 */

// ----------[ Setup ]----------

defineProps<{
    reader: RecordReaderData;
    preview?: FilePreviewData;
}>();

// ----------[ Composables ]----------

const navigation = useRecordNavigation();

// ----------[ Lifecycle ]----------

onMounted(() => window.addEventListener("keydown", closeOnEscape));
onBeforeUnmount(() => window.removeEventListener("keydown", closeOnEscape));

// ----------[ Methods ]----------

function closeOnEscape(event: KeyboardEvent): void {
    const close = navigation.value.close;

    if (event.key !== "Escape" || event.defaultPrevented || close === undefined) return;

    router.visit(close.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <RecordReader :reader="reader" fills>
        <template #main>
            <FileReaderPreview :preview="preview" />
        </template>
    </RecordReader>
</template>
