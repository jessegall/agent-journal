<script setup lang="ts">
import QuestionReader from "../reader/QuestionReader.vue";
import type { ChatQuestionPage } from "@generated/types/questions";

/**
 * The panel beside a chat that reads one question put in it and answers it.
 */

// ----------[ Setup ]----------

defineProps<Pick<ChatQuestionPage, "record" | "question">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <QuestionReader :reader="record" :question="question" />
</template>
