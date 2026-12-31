<script setup lang="ts">
import DataTable from "@components/display/DataTable.vue";
import type { DataTableColumn } from "@components/display/DataTableCells.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import RequestLogCell from "./RequestLogCell.vue";
import type { RequestLogData, RequestLogItemData } from "@/generated/types/core";
import { computed } from "vue";

/**
 * The Request log section: the newest requests the journal served, newest first; a row opens its details in the panel
 * beside the log.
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

function keyOf(item: RequestLogItemData): string {
    return item.entry.id;
}

function hrefOf(item: RequestLogItemData): string {
    return item.href;
}

function isOpen(item: RequestLogItemData): boolean {
    return item.isOpen;
}
</script>

<template>
    <section class="@container" data-request-log>
        <template v-if="requestLog.items.length > 0">
            <DataTable
                :columns="columns"
                :items="requestLog.items"
                :item-key="keyOf"
                :item-href="hrefOf"
                :is-open="isOpen"
            >
                <template #cell="{ column, item }">
                    <RequestLogCell :column="column.key" :entry="item.entry" :actor-name="item.actorName" />
                </template>
            </DataTable>
        </template>
        <template v-else>
            <SettingsEmpty :title="requestLog.emptyText" />
        </template>
    </section>
</template>
