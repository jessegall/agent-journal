<script setup lang="ts">
import Meter from "@components/display/Meter.vue";
import type { ServicesPageData } from "@generated/types/settings";

defineProps<{ machine: NonNullable<ServicesPageData["machine"]> }>();

function gigabytes(bytes: number): string {
    return `${(bytes / 1_000_000_000).toFixed(1)} GB`;
}

function share(used: number, total: number): number {
    return total > 0 ? Math.round(100 * used / total) : 0;
}
</script>

<template>
    <dl class="flex flex-wrap gap-x-6 gap-y-2 border-b border-line px-4 py-3 text-small">
        <div v-if="machine.cpuPercent !== null" class="flex items-center gap-2">
            <dt class="text-text-3">Machine CPU</dt>
            <dd class="flex items-center gap-2">
                <Meter :value="machine.cpuPercent" label="Machine CPU usage" />
                <span class="tabular-nums">{{ machine.cpuPercent }}%</span>
            </dd>
        </div>
        <div class="flex items-center gap-2">
            <dt class="text-text-3">Memory</dt>
            <dd class="tabular-nums">
                {{ gigabytes(machine.memoryUsed) }} of {{ gigabytes(machine.memoryTotal) }} ({{ share(machine.memoryUsed, machine.memoryTotal) }}%)
            </dd>
        </div>
        <div v-if="machine.diskTotal > 0" class="flex items-center gap-2">
            <dt class="text-text-3">Disk</dt>
            <dd class="tabular-nums">
                {{ gigabytes(machine.diskUsed) }} of {{ gigabytes(machine.diskTotal) }} ({{ share(machine.diskUsed, machine.diskTotal) }}%)
            </dd>
        </div>
    </dl>
</template>
