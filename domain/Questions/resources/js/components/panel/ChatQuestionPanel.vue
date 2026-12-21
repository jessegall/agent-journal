<script setup lang="ts">
import QuestionReader from "../reader/QuestionReader.vue";
import type { ChatQuestionPage } from "@generated/types/questions";

/**
 * The panel beside a chat that reads one question put in it and answers it.
 */

// ----------[ Setup ]----------

defineProps<Partial<Pick<ChatQuestionPage, "record" | "question">>>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="record && question"><QuestionReader :reader="record" :question="question" /></template>
</template>
