<script setup lang="ts">
import Badge from "@components/feedback/Badge.vue";
import Meter from "@components/display/Meter.vue";
import type { TaskData } from "@generated/types/tasks";

/**
 * The tasks of a plan, each as a card.
 */
defineProps<{ tasks: TaskData[] }>();
const emit = defineEmits<{ open: [task: TaskData] }>();
</script>

<template>
    <section class="space-y-2">
        <template v-for="task in tasks" :key="task.id">
            <article
                class="mt-1 flex flex-col gap-2 rounded-card border border-line bg-bg-2 p-4"
                :class="{ 'opacity-50': task.isDone }"
                data-task-card
            >
                <header class="flex items-center gap-2">
                    <h3 class="text-body font-semibold text-text">{{ task.title }}</h3>
                    <Badge tone="good" size="sm" />
                    <button type="button" class="ml-auto text-small text-text-3" @click.stop="emit('open', task)">
                        Open
                    </button>
                </header>
                <p class="text-small text-text-2 italic">No text yet</p>
                <footer class="flex gap-2 text-badge">
                    <template v-if="task.steps > 0">
                        <Meter :value="task.done" :max="task.steps" />
                    </template>
                </footer>
            </article>
        </template>
    </section>
</template>
