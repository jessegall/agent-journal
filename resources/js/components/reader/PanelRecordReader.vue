<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";
import type { PagePanelData, RecordReaderData } from "@/generated/types/core";

/**
 * A record's reader, with the panel any domain adds to the record beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<
    RecordParts & {
        reader: RecordReaderData;
        panel: PagePanelData;
    }
>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <PagePanelLayout :panel="panel">
        <RecordReader :reader="reader" v-bind="partsOf(props)" />
        <template v-if="panel.component" #panel>
            <PageComponent :named="panel.component" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
