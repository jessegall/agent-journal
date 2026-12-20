<script setup lang="ts">
import DataTable from "@components/display/DataTable.vue";
import type { DataTableColumn } from "@components/display/DataTableCells.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { dateTime } from "@shared/format";
import type { EngineServiceItemData, ServicesLabelsData, StateTone } from "@/generated/types/core";
import { computed } from "vue";

/**
 * The journal's own services as the updater reports them: name and role, status, health, since, CPU, memory and
 * restarts. A row opens its log in the panel beside the list, beside which it shows only its first three columns.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    items: EngineServiceItemData[];
    labels: ServicesLabelsData;
    chosen: string | null;
}>();

const SHOWN_BESIDE_LOG = 3;

// ----------[ Computed ]----------

const allColumns = computed<DataTableColumn[]>(() => [
    { key: "service", label: props.labels.service },
    { key: "status", label: props.labels.status },
    { key: "health", label: props.labels.health },
    { key: "since", label: props.labels.since },
    { key: "cpu", label: props.labels.cpu, isNumeric: true },
    { key: "memory", label: props.labels.memory, isNumeric: true },
    { key: "restarts", label: props.labels.restarts, isNumeric: true },
]);

const columns = computed(() => (props.chosen ? allColumns.value.slice(0, SHOWN_BESIDE_LOG) : allColumns.value));

// ----------[ Methods ]----------

function keyOf(item: EngineServiceItemData): string {
    return item.container;
}

function toneOf(item: EngineServiceItemData): StateTone {
    if (item.isRunning) return "good";

    return item.statusLabel === props.labels.notReported ? "waiting" : "danger";
}

function hrefOf(item: EngineServiceItemData): string {
    return item.logHref;
}

function isChosen(item: EngineServiceItemData): boolean {
    return props.chosen === item.container;
}
</script>

<template>
    <DataTable :columns="columns" :items="items" :item-key="keyOf" :item-href="hrefOf" :is-open="isChosen">
        <template #cell="{ column, item }">
            <SwitchCase :value="column.key">
                <template #service>
                    <span class="flex flex-col py-1">
                        <span class="font-mono text-small text-text">{{ item.name }}</span>
                        <span class="text-badge text-text-3">{{ item.role }}</span>
                    </span>
                </template>
                <template #status>
                    <StateBadge :label="item.statusLabel" :tone="toneOf(item)" />
                </template>
                <template #health>
                    <span class="text-small text-text-2">{{ item.health }}</span>
                </template>
                <template #since>
                    <span class="text-small text-text-2">{{ dateTime(item.startedAt) }}</span>
                </template>
                <template #cpu>
                    <span class="text-small text-text-2">{{ item.cpu }}</span>
                </template>
                <template #memory>
                    <span class="text-small text-text-2">{{ item.memory }}</span>
                </template>
                <template #restarts>
                    <span class="text-small text-text-2">{{ item.restarts }}</span>
                </template>
            </SwitchCase>
        </template>
    </DataTable>
</template>
