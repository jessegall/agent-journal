<script setup lang="ts">
import TaskGraph from "@domain/tasks/exports/TaskGraph";
import { planGraph, planGraphNode } from "@generated/routes/plans";
import type { PlanGraphPage } from "@generated/types/plans";

/**
 * A plan's Graph tab: its tasks as a graph, whose chosen task has the plan's own graph address.
 */
defineOptions({ inheritAttrs: false });
defineProps<Pick<PlanGraphPage, "graph" | "target">>();
</script>

<template>
    <TaskGraph
        v-bind="graph"
        :graph-address="planGraph({ plan: target.card.number }).url"
        :node-address="(node: string) => planGraphNode({ plan: target.card.number, node }).url"
    />
</template>
