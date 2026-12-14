<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { AgentShowPage } from "@generated/types/agents";

/**
 * An agent's reader, with the panel any domain adds to an agent beside it.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<AgentShowPage>, "reader" | "panel">>();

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
