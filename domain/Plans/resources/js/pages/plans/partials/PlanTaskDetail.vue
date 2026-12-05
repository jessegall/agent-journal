<script setup lang="ts">
import { computed } from "vue";
import Stack from "@components/layout/Stack.vue";
import IconButton from "@components/button/IconButton.vue";
import Button from "@components/button/Button.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Reader from "@components/reader/Reader.vue";
import type { PlanTaskPageTargetData } from "@generated/types/plans";

/**
 * A task of a plan beside the plans: the way back to the plan, its title and brief, its number and state, and Open
 * task for the task's own page.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: PlanTaskPageTargetData }>();
const task = computed(() => props.target);
</script>

<template>
    <Stack data-plan-task-detail gap="none">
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
    </Stack>
</template>
