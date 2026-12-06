<script setup lang="ts">
import type { ServiceGroup, ServiceListItemData } from "@generated/types/settings";
import ListItem from "@components/list/ListItem.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { timeAgo } from "@shared/format";
import { serviceState } from "../../../settings/services";

defineProps<{
    group: ServiceGroup;
    items: ServiceListItemData[];
    isReported: boolean;
    isUpdating: boolean;
    selected?: string;
}>();
const emit = defineEmits<{ open: [item: ServiceListItemData] }>();

/** The columns beside the name: Status alone while a log is open, with Health, Since and Restarts otherwise. */
const COLUMNS = "grid-cols-[minmax(0,1fr)_112px]";
const WIDE_COLUMNS = "lg:grid-cols-[minmax(0,1fr)_112px_64px_96px_88px_96px_72px]";

/** How long ago the service last started, or a dash when it was never seen starting. */
function since(item: ServiceListItemData): string {
    return item.startedAt === null ? "—" : timeAgo(item.startedAt);
}

function cpu(service: ServiceListItemData): string {
    const usage = service.usage?.cpuPercent;
    return typeof usage === "number" ? `${usage.toFixed(1)}%` : "—";
}

function memory(service: ServiceListItemData): string {
    const usage = service.usage;
    return usage ? `${(usage.memoryBytes / 1024 ** 2).toFixed(1)} MiB` : "—";
}
</script>

<template>
    <div>
        <div class="grid items-center gap-3 border-b border-line px-3 py-1 text-group text-text-3"
            :class="[COLUMNS, { [WIDE_COLUMNS]: !selected }]" aria-hidden="true">
            <span>{{ group === "engine" ? "Service" : "Container" }}</span>
            <span>Status</span>
            <template v-if="!selected">
                <span class="hidden lg:block">CPU</span>
                <span class="hidden lg:block">Memory</span>
                <span class="hidden lg:block">Health</span>
                <span class="hidden lg:block">Since</span>
                <span class="hidden lg:block">Restarts</span>
            </template>
        </div>
        <ul role="list">
            <template v-for="service in items" :key="service.name">
                <li>
                    <ListItem variant="grid" :selected="selected === service.name" :dim="!isReported"
                        :class="[COLUMNS, { [WIDE_COLUMNS]: !selected }]"
                        :data-service-name="service.name" @click="emit('open', service)">
                        <template #title><span class="font-mono">{{ service.name }}</span></template>
                        <template v-if="service.role" #subline>{{ service.role }}</template>
                        <template #trail>
                            <StateBadge v-bind="serviceState(service, isReported, isUpdating)" />
                            <template v-if="!selected">
                                <span class="hidden text-small tabular-nums text-text-2 lg:block" data-service-cpu>{{ cpu(service) }}</span>
                                <span class="hidden text-small tabular-nums text-text-2 lg:block" data-service-memory>{{ memory(service) }}</span>
                                <span class="hidden text-small text-text-2 lg:block" data-service-health>{{ service.health || "—" }}</span>
                                <span class="hidden text-small text-text-3 tabular-nums lg:block" data-service-since>{{ since(service) }}</span>
                                <span class="hidden text-small tabular-nums lg:block" :class="service.restarts > 0 ? 'text-tone-warn' : 'text-text-3'"
                                    data-service-restarts>{{ service.restarts }}</span>
                            </template>
                        </template>
                    </ListItem>
                </li>
            </template>
        </ul>
    </div>
</template>
