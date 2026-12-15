<script setup lang="ts">
import DataTable from "@components/display/DataTable.vue";
import type { DataTableColumn } from "@components/display/DataTable.vue";
import QuietLine from "@components/list/QuietLine.vue";
import RequestLogCell from "./RequestLogCell.vue";
import type { RequestLogData, RequestLogEntryResource } from "@/generated/types/core";
import { computed } from "vue";

/**
 * The Request log section: the newest requests the journal served, newest first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    requestLog: RequestLogData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const columns = computed<DataTableColumn[]>(() => [
    { key: "time", label: props.requestLog.timeLabel },
    { key: "request", label: props.requestLog.requestLabel },
    { key: "status", label: props.requestLog.statusLabel, isNumeric: true },
    { key: "duration", label: props.requestLog.durationLabel, isNumeric: true },
]);

// ----------[ Methods ]----------

function keyOf(entry: RequestLogEntryResource): string {
    return entry.id;
}
</script>

<template>
    <section class="px-2.5 pt-2" data-request-log>
        <template v-if="requestLog.entries.length > 0">
            <DataTable :columns="columns" :items="requestLog.entries" :item-key="keyOf">
                <template #cell="{ column, item }">
                    <RequestLogCell :column="column.key" :entry="item" />
                </template>
            </DataTable>
        </template>
        <template v-else>
            <QuietLine :icon="null" :text="requestLog.emptyText" />
        </template>
    </section>
</template>
