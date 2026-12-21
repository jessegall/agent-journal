<script setup lang="ts">
import CardParagraph from "@components/display/CardParagraph.vue";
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
        <CardParagraph :text="card.line" data-task-card-line />
    </template>
</template>
