<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { PagePanelData, RecordReaderData } from "@/generated/types/core";

/**
 * A record's reader, with the panel any domain adds to the record beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    reader: RecordReaderData;
    panel: PagePanelData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <PagePanelLayout :panel="panel">
        <RecordReader :reader="reader" />
        <template v-if="panel.component" #panel>
            <component :is="pageComponent(panel.component)" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
