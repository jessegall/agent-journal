<script setup lang="ts">
import DataTable from "@components/display/DataTable.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { DataTableColumn } from "@components/display/DataTable.vue";
import type { AgentContainerItemData, ServicesLabelsData } from "@/generated/types/core";
import { computed } from "vue";
import ServicesAgentCell from "./ServicesAgentCell.vue";

/**
 * The containers of the agent daemon: what each one is for, who it belongs to, its state and since when. Choosing one
 * asks for its log.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    items: AgentContainerItemData[];
    labels: ServicesLabelsData;
    chosen: string | null;
}>();

const emit = defineEmits<{
    pick: [container: string];
}>();

// ----------[ Computed ]----------

const columns = computed<DataTableColumn[]>(() => [
    { key: "container", label: props.labels.container },
    { key: "purpose", label: props.labels.purpose },
    { key: "status", label: props.labels.status },
    { key: "since", label: props.labels.since },
]);

// ----------[ Methods ]----------

function keyOf(item: AgentContainerItemData): string {
    return item.container;
}
</script>

<template>
    <template v-if="items.length > 0">
        <DataTable :columns="columns" :items="items" :item-key="keyOf">
            <template #cell="{ column, item }">
                <ServicesAgentCell
                    :column="column.key"
                    :item="item"
                    :is-chosen="chosen === item.container"
                    @pick="emit('pick', $event)"
                />
            </template>
        </DataTable>
    </template>
    <template v-else>
        <EmptyState :title="labels.noAgentsTitle" :text="labels.noAgentsText" />
    </template>
</template>
