<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from "vue";
import { runTime } from "@shared/format";

/**
 * How long something runs since it began, counting on each second.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    since: string;
}>();

const TICK_MS = 1000;
const TIMER = setInterval(() => (now.value = Date.now()), TICK_MS);

// ----------[ State ]----------

const now = ref(Date.now());

// ----------[ Computed ]----------

const elapsed = computed(() => runTime(Math.max(0, now.value - Date.parse(props.since))));

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearInterval(TIMER));
</script>

<template>
    <span class="tabular-nums">{{ elapsed }}</span>
</template>
