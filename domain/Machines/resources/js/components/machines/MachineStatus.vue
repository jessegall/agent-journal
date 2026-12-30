<script setup lang="ts">
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { MachineStatusData } from "@generated/types/machines";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";

/**
 * Whether a right of a machine is up, with since when and from where.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    status: MachineStatusData;
}>();

// ----------[ Computed ]----------

const details = computed(() => {
    const since = props.status.since
        ? translate("machines.frontend.since", { time: dateTime(props.status.since) })
        : "";
    const from = props.status.from ? translate("machines.frontend.from", { address: props.status.from }) : "";

    return [since, from].filter((part) => part !== "").join(" · ");
});
</script>

<template>
    <span class="inline-flex flex-wrap items-center gap-x-2">
        <StateBadge :label="status.label" :tone="status.tone" />
        <template v-if="details">
            <span class="text-small text-text-3">{{ details }}</span>
        </template>
    </span>
</template>
