<script setup lang="ts">
import type { ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import type { ArtifactListItemData } from "@generated/types/artifacts";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ArtifactLines from "../../components/ArtifactLines.vue";

/**
 * The artifacts: the list page with its items in columns.
 */

// ----------[ Types ]----------

type ArtifactResults = ListResultsData & { items: ArtifactListItemData[] };

// ----------[ Setup ]----------

defineProps<{
    results: ArtifactResults;
    frame: ListFrameData;
    filters: ListFiltersData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="null" data-artifacts-page>
        <template #items>
            <ArtifactLines :items="results.items" />
        </template>
    </ListPageLayout>
</template>
