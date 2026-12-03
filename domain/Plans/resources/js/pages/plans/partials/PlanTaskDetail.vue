<script setup lang="ts">
import IconButton from "@library/IconButton";
import Button from "@library/Button";
import FactItem from "@library/FactItem";
import FactList from "@library/FactList";
import Reader from "@library/Reader";
import type { PlanTaskView } from "@generated/types/plans";

/**
 * A task of a plan beside the plans: the way back to the plan, its title and brief, its number and state, and Open
 * task for the task's own page.
 */
defineProps<{ task: PlanTaskView }>();
</script>

<template>
    <div class="flex flex-col" data-plan-task-detail>
        <div class="px-5.5 pt-3">
            <IconButton icon="back" :href="task.planUrl" :label="`Back to plan ${task.planNumber}`" />
        </div>
        <Reader :title="task.title" :abstract="task.brief">
            <template #actions><Button :href="task.taskUrl" size="small">Open task</Button></template>
            <FactList class="mt-3">
                <FactItem term="Task">{{ task.number }}</FactItem>
                <FactItem term="State">{{ task.status.charAt(0).toUpperCase() + task.status.slice(1) }}</FactItem>
            </FactList>
        </Reader>
    </div>
</template>
