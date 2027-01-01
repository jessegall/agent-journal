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
    <div class="px-3 pt-0.5 pb-3">
        <QuestionAnswer :question="card.question" is-in-card @changed="emit('changed')" />
    </div>
</template>
