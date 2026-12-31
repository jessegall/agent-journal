<script setup lang="ts">
import DataTable from "@components/display/DataTable.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import type { DataTableColumn } from "@components/display/DataTableCells.vue";
import type { AgentContainerItemData, AgentServicesData, ServicesLabelsData } from "@/generated/types/core";
import { computed } from "vue";
import ServicesAgentCell from "./ServicesAgentCell.vue";

/**
 * The containers of the agent daemon: what each one is for, who it belongs to, its state and since when. A row opens
 * its log in the panel beside the list.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agents: AgentServicesData;
    labels: ServicesLabelsData;
    chosen: string | null;
}>();

// ----------[ Computed ]----------

const allColumns = computed<DataTableColumn[]>(() => [
    { key: "container", label: props.labels.container },
    { key: "purpose", label: props.labels.purpose },
    { key: "status", label: props.labels.status },
    { key: "since", label: props.labels.since, isExtra: true },
]);

const columns = computed(() => (props.chosen ? allColumns.value.filter(({ isExtra }) => !isExtra) : allColumns.value));

// ----------[ Methods ]----------

function keyOf(item: AgentContainerItemData): string {
    return item.container;
}

function hrefOf(item: AgentContainerItemData): string {
    return item.logHref;
}

function isChosen(item: AgentContainerItemData): boolean {
    return props.chosen === item.container;
}
</script>

<template>
    <template v-if="agents.items.length > 0">
        <DataTable :columns="columns" :items="agents.items" :item-key="keyOf" :item-href="hrefOf" :is-open="isChosen">
            <template #cell="{ column, item }">
                <ServicesAgentCell :column="column.key" :item="item" />
            </template>
        </DataTable>
    </template>
    <template v-else>
        <SettingsEmpty :title="agents.noAgentsTitle" :line="agents.noAgentsText" />
    </template>
</template>
