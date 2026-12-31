<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListDetailData, ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import { useBellEntries } from "../../composables/useBellEntries";
import { openNotification } from "../../composables/openNotification";

/**
 * The notifications: the list page, which says it is empty only while no alert stands above it either. Opening a row
 * marks its notification read.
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

// ----------[ Methods ]----------

/** Opens the row that was clicked, which marks its notification read. */
function openRow(event: MouseEvent): void {
    if (!(event.target instanceof Element)) return;

    const row = event.target.closest<HTMLElement>("[data-list-page-row]");
    const item = props.results.items.find(({ key }) => key === row?.dataset.listPageRow);

    if (item !== undefined) openNotification(event, item);
}
</script>

<template>
    <div class="contents" @click.capture="openRow($event)">
        <ListPageLayout v-bind="props" :page-props="{ ...$attrs }">
            <template v-if="alerts.length > 0" #empty>
                <span />
            </template>
        </ListPageLayout>
    </div>
</template>
