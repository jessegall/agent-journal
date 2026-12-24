<script setup lang="ts">
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { runTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { ProcessStateData } from "@/generated/types/core";

/**
 * How far a process is, in its tone: its place in the line, how long it runs, counted on while it does, or how it ended.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    state: ProcessStateData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const elapsedMs = computed(() => {
    if (props.state.runningSince === null) return props.state.elapsedMs ?? 0;

    return Math.max(0, now.value.getTime() - Date.parse(props.state.runningSince));
});

const label = computed(() => props.state.words.replace(":time", runTime(elapsedMs.value, false)));
</script>

<template>
    <StateBadge :label="label" :tone="state.tone" class="tabular-nums" />
</template>
