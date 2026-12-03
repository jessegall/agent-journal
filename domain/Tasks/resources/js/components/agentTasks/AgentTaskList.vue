<script setup lang="ts">
import EmptyState from "@library/EmptyState";
import { Link } from "@inertiajs/vue3";
import { load, tasksAgentTasks } from "@library/loaders";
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
        <p class="p-3 text-small text-text-3" role="status">Reading the tasks…</p>
    </template>
    <template v-else-if="tasks.rows.length === 0">
        <div class="p-6"><EmptyState title="No tasks" text="The child holds no task." /></div>
    </template>
    <template v-else>
        <ul class="divide-y divide-line" data-subagent-tasks>
            <template v-for="row in tasks.rows" :key="row.id">
                <li>
                    <Link
                        :href="taskRoute.url(row.number)"
                        class="flex items-baseline gap-3 px-3 py-2 text-small hover:bg-hover"
                    >
                        <span class="flex-none text-text-3 tabular-nums">#{{ row.number }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ row.title }}</span>
                        <span class="flex-none text-badge text-text-3 capitalize">{{ row.status }}</span>
                    </Link>
                </li>
            </template>
        </ul>
    </template>
</template>
