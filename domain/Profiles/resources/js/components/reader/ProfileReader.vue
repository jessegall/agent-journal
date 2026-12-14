<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { ProfileShowPage } from "@generated/types/profiles";

/**
 * A profile's reader, with the panel any domain adds to a profile beside it.
 */

// ----------[ Setup ]----------

defineProps<Pick<Required<ProfileShowPage>, "reader" | "panel">>();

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
