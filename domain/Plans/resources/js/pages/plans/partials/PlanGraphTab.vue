<script setup lang="ts">
import TaskGraph from "@domain/tasks/exports/TaskGraph";
import type { PlanGraphPage } from "@generated/types/plans";

/**
 * A plan's Graph tab: its tasks as a graph.
 */
defineOptions({ inheritAttrs: false });
defineProps<Pick<PlanGraphPage, "graph">>();
</script>

<template>
    <TaskGraph v-bind="graph" />
</template>
