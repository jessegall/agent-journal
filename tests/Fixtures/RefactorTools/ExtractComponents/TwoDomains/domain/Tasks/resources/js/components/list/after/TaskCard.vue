<script setup lang="ts">
import Meter from "@components/display/Meter.vue";
import RecordSummary from "@components/display/RecordSummary.vue";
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
            <RecordSummary
                class="mt-1"
                :class="{ 'opacity-50': task.isDone }"
                :title="task.title"
                tone="good"
                text-class="italic"
                text="No text yet"
                data-task-card
                @click="emit('open', task)"
            >
                <template v-if="task.steps > 0">
                    <Meter :value="task.done" :max="task.steps" />
                </template>
            </RecordSummary>
        </template>
    </section>
</template>
