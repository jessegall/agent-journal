<script setup lang="ts">
import type { TaskCardData } from "@generated/types/tasks";

/**
 * What stands under a task's title on its card: the last line of its log, or what it is about while nothing is logged.
 */

// ----------[ Setup ]----------

defineProps<{
    card: TaskCardData;
}>();
</script>

<template>
    <template v-if="card.line">
        <p class="px-3 pt-0.5 pb-3 text-body wrap-anywhere text-text-2" data-task-card-line v-text="card.line" />
    </template>
</template>
