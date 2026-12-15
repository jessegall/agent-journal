<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import DataTable from "@components/display/DataTable.vue";
import type { DataTableColumn } from "@components/display/DataTable.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { dateTime } from "@shared/format";
import type { EngineServiceItemData, ServicesLabelsData, StateTone } from "@/generated/types/core";
import { computed } from "vue";

/**
 * The journal's own services as the updater reports them: name and role, status, health, since and restarts. Choosing
 * a service asks for its log.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    items: EngineServiceItemData[];
    labels: ServicesLabelsData;
    chosen: string | null;
}>();

const emit = defineEmits<{
    pick: [container: string];
}>();

// ----------[ Computed ]----------

const columns = computed<DataTableColumn[]>(() => [
    { key: "service", label: props.labels.service },
    { key: "status", label: props.labels.status },
    { key: "health", label: props.labels.health },
    { key: "since", label: props.labels.since },
    { key: "restarts", label: props.labels.restarts, isNumeric: true },
]);

// ----------[ Methods ]----------

function keyOf(item: EngineServiceItemData): string {
    return item.container;
}

function toneOf(item: EngineServiceItemData): StateTone {
    if (item.isRunning) return "good";

    return item.statusLabel === props.labels.notReported ? "waiting" : "danger";
}

function nameClass(item: EngineServiceItemData): string {
    return props.chosen === item.container ? "font-semibold text-text" : "text-text";
}
</script>

<template>
    <DataTable :columns="columns" :items="items" :item-key="keyOf">
        <template #cell="{ column, item }">
            <SwitchCase :value="column.key">
                <template #service>
                    <BaseButton class="flex flex-col py-1 text-left" @click="emit('pick', item.container)">
                        <span class="font-mono text-small" :class="nameClass(item)">{{ item.name }}</span>
                        <span class="text-badge text-text-3">{{ item.role }}</span>
                    </BaseButton>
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
                <template #restarts>
                    <span class="text-small text-text-2">{{ item.restarts }}</span>
                </template>
            </SwitchCase>
        </template>
    </DataTable>
</template>
