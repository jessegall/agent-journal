<script setup lang="ts">
import { computed, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PreviewBar from "@components/reader/PreviewBar.vue";
import { translate } from "@shared/translate";

/**
 * A PDF shown by the browser one page at a time, without the browser's own toolbar and page strip, with buttons to the
 * previous and the next page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    src: string;
    name: string;
}>();

const BARE_VIEWER = "toolbar=0&navpanes=0&view=FitH";

// ----------[ State ]----------

const page = ref(1);

// ----------[ Computed ]----------

const pageSrc = computed(() => `${props.src}#page=${page.value}&${BARE_VIEWER}`);
const pageLabel = computed(() => translate("chat.frontend.reader.pdf_preview.page", { page: page.value }));

// ----------[ Methods ]----------

function turnBy(step: number): void {
    page.value = Math.max(1, page.value + step);
}
</script>

<template>
    <div class="flex h-full flex-col" data-pdf-preview>
        <div class="min-h-0 flex-1 bg-bg-2">
            <iframe :key="page" :src="pageSrc" :aria-label="name" class="size-full border-0" data-pdf-frame />
        </div>
        <PreviewBar centred>
            <IconButton
                icon="chevron-back"
                :label="translate('core.frontend.reader.pdf_preview.previous')"
                :disabled="page === 1"
                data-pdf-previous
                @click="turnBy(-1)"
            />
            <span class="tabular-nums" data-pdf-page>{{ pageLabel }}</span>
            <IconButton
                icon="chevron"
                :label="translate('core.frontend.reader.pdf_preview.next')"
                data-pdf-next
                @click="turnBy(1)"
            />
        </PreviewBar>
    </div>
</template>
