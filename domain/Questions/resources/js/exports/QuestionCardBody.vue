<script setup lang="ts">
import QuestionAnswer from "../components/QuestionAnswer.vue";
import type { QuestionCardData } from "@generated/types/questions";

/**
 * What stands under a question's title on its card: the question, to answer in place.
 */

// ----------[ Setup ]----------

defineProps<{
    card: QuestionCardData;
}>();

const emit = defineEmits<{
    changed: [];
}>();
</script>

<template>
    <QuestionAnswer class="px-3 pb-3" :question="card.question" @changed="emit('changed')" />
</template>
