<script setup lang="ts">
import type { ServiceGroup, ServiceRowData } from "@generated/types/settings";
import Dot from "@library/Dot";
import ListRow from "@library/ListRow";
import StateBadge from "@library/StateBadge";
import { timeAgo } from "@library/format";
import { serviceState } from "../../../services";

defineProps<{
    group: ServiceGroup;
    rows: ServiceRowData[];
    isReported: boolean;
    isUpdating: boolean;
    selected?: string;
}>();
const emit = defineEmits<{ open: [row: ServiceRowData] }>();

/** The columns beside the name: Status alone while a log is open, with Health, Since and Restarts otherwise. */
const COLUMNS = "grid-cols-[16px_minmax(0,1fr)_112px]";
const WIDE_COLUMNS = "lg:grid-cols-[16px_minmax(0,1fr)_112px_88px_96px_72px]";

/** How long ago the service last started, or a dash when it was never seen starting. */
function since(row: ServiceRowData): string {
    return row.startedAt === null ? "—" : timeAgo(row.startedAt);
}
</script>

<template>
    <div>
        <div class="grid items-center gap-3 border-b border-line px-3 py-2 text-group text-text-3"
            :class="[COLUMNS, { [WIDE_COLUMNS]: !selected }]" aria-hidden="true">
            <span />
            <span>{{ group === "engine" ? "Service" : "Container" }}</span>
            <span>Status</span>
            <template v-if="!selected">
                <span class="hidden lg:block">Health</span>
                <span class="hidden lg:block">Since</span>
                <span class="hidden lg:block">Restarts</span>
            </template>
        </div>
        <ul role="list">
            <template v-for="row in rows" :key="row.name">
                <li>
                    <ListRow variant="grid" :selected="selected === row.name" :dim="!isReported"
                        :class="[COLUMNS, { [WIDE_COLUMNS]: !selected }]"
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
                        <template v-if="row.role" #subline>{{ row.role }}</template>
                        <template #trail>
                            <StateBadge v-bind="serviceState(row, isReported, isUpdating)" />
                            <template v-if="!selected">
                                <span class="hidden text-small text-text-2 lg:block" data-service-health>{{ row.health || "—" }}</span>
                                <span class="hidden text-small text-text-3 tabular-nums lg:block" data-service-since>{{ since(row) }}</span>
                                <span class="hidden text-small tabular-nums lg:block" :class="row.restarts > 0 ? 'text-tone-warn' : 'text-text-3'"
                                    data-service-restarts>{{ row.restarts }}</span>
                            </template>
                        </template>
                    </ListRow>
                </li>
            </template>
        </ul>
    </div>
</template>
