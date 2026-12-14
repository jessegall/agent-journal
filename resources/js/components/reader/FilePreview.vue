<script setup lang="ts">
import CodePreview from "@components/reader/CodePreview.vue";
import ImagePreview from "@components/reader/ImagePreview.vue";
import PdfPreview from "@components/reader/PdfPreview.vue";
import PreviewNotice from "@components/reader/PreviewNotice.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import RichText from "@components/text/RichText.vue";
import type { FilePreviewData } from "@/generated/types/core";

/**
 * A file as it reads, by how it shows: Markdown as a page, text, numbered code, an image, a PDF, or the notice of why it
 * shows nothing, with its download while it is still stored.
 */

// ----------[ Types ]----------

export type { FilePreviewData };

// ----------[ Setup ]----------

defineProps<{
    preview: FilePreviewData;
}>();
</script>

<template>
    <SwitchCase :value="preview.type">
        <template #markdown>
            <template v-if="preview.html">
                <article class="mx-auto max-w-140 px-8 py-7 text-body text-text" data-file-preview-markdown>
                    <RichText :html="preview.html" />
                </article>
            </template>
        </template>
        <template #text>
            <p
                class="mx-auto max-w-140 px-8 py-7 text-body whitespace-pre-wrap text-text"
                data-file-preview-text
                v-text="preview.text"
            />
        </template>
        <template #code>
            <template v-if="preview.text">
                <CodePreview :text="preview.text" :language="preview.language" />
            </template>
        </template>
        <template #image>
            <template v-if="preview.contentHref">
                <ImagePreview :src="preview.contentHref" :name="preview.name" />
            </template>
        </template>
        <template #pdf>
            <template v-if="preview.contentHref">
                <PdfPreview :src="preview.contentHref" :name="preview.name" />
            </template>
        </template>
        <template #default>
            <template v-if="preview.notice">
                <PreviewNotice :notice="preview.notice" :download="preview.download" />
            </template>
        </template>
    </SwitchCase>
</template>
