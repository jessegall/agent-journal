<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListDetailData, ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import { useBellEntries } from "../../composables/useBellEntries";

/**
 * The notifications: the list page, which says it is empty only while no alert stands above it either.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    detail?: ListDetailData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { alerts } = useBellEntries();
</script>

<template>
    <ListPageLayout v-bind="props" :page-props="{ ...$attrs }">
        <template v-if="alerts.length > 0" #empty>
            <span />
        </template>
    </ListPageLayout>
</template>
