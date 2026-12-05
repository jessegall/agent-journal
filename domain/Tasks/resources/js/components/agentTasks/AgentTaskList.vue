<script setup lang="ts">
import InlineLoading from "@components/feedback/InlineLoading.vue";
import LinkedListItem from "@components/list/LinkedListItem.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { load, tasksAgentTasks } from "@shared/loaders";
import type { TaskListView } from "@generated/types/tasks";
import { task as taskRoute } from "@generated/routes/tasks";
import { ref, watch } from "vue";

/**
 * The tasks one agent holds, each linking to its task page; read when it is first shown and again for another agent.
 */
const props = defineProps<{ agentId: string }>();

const tasks = ref<TaskListView | null>(null);

watch(
    () => props.agentId,
    (agentId) => {
        tasks.value = null;
        load(tasksAgentTasks, { agentId }).then((answer) => {
            if (answer.status === "ok") tasks.value = answer.value;
        });
    },
    { immediate: true },
);
</script>

<template>
    <template v-if="tasks === null">
        <InlineLoading class="p-3">Reading the tasks…</InlineLoading>
    </template>
    <template v-else-if="tasks.items.length === 0">
        <div class="p-6"><EmptyState title="No tasks" text="The child holds no task." /></div>
    </template>
    <template v-else>
        <ul class="divide-y divide-line" data-subagent-tasks>
            <template v-for="task in tasks.items" :key="task.id">
                <LinkedListItem :href="taskRoute.url(task.number)" :status="task.status" compact>
                    <template #title>
                        <span class="mr-2 text-text-3 tabular-nums">#{{ task.number }}</span>{{ task.title }}
                    </template>
                </LinkedListItem>
            </template>
        </ul>
    </template>
</template>
