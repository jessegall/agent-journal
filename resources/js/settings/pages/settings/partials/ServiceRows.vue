<script setup lang="ts">
import type { ServiceGroup, ServiceRowData } from "@generated/types/settings";
import Dot from "@library/Dot";
import ListRow from "@library/ListRow";
import StateBadge from "@library/StateBadge";
import { serviceState } from "../../../services";

defineProps<{
    group: ServiceGroup;
    rows: ServiceRowData[];
    isReported: boolean;
    isUpdating: boolean;
    selected?: string;
}>();
const emit = defineEmits<{ open: [row: ServiceRowData] }>();
</script>

<template>
    <div>
        <div class="grid grid-cols-[16px_minmax(0,1fr)_112px] items-center gap-3 border-b border-line px-3 py-2 text-group text-text-3"
            :class="{ 'lg:grid-cols-[16px_minmax(0,1fr)_112px_1fr]': !selected }" aria-hidden="true">
            <span />
            <span>{{ group === "engine" ? "Service" : "Container" }}</span>
            <span>Status</span>
            <template v-if="!selected">
                <span class="hidden lg:block">Details</span>
            </template>
        </div>
        <ul role="list">
            <template v-for="row in rows" :key="row.name">
                <li>
                    <ListRow variant="grid" :selected="selected === row.name" :dim="!isReported"
                        class="grid-cols-[16px_minmax(0,1fr)_112px]"
                        :class="{ 'lg:grid-cols-[16px_minmax(0,1fr)_112px_1fr]': !selected }"
                        :data-service-name="row.name" @click="emit('open', row)">
                        <template #lead>
                            <span class="flex justify-center">
                                <template v-if="!isReported">
                                    <Dot tone="hollow" />
                                </template>
                                <template v-else-if="serviceState(row, isReported, isUpdating).tone === 'danger'">
                                    <Dot state="failed" />
                                </template>
                            </span>
                        </template>
                        <template #title><span class="font-mono">{{ row.name }}</span></template>
                        <template #trail>
                            <StateBadge v-bind="serviceState(row, isReported, isUpdating)" />
                            <template v-if="!selected">
                                <span class="hidden truncate text-small text-text-3 lg:block">
                                    {{ row.detail ?? "—" }}
                                </span>
                            </template>
                        </template>
                    </ListRow>
                </li>
            </template>
        </ul>
    </div>
</template>
