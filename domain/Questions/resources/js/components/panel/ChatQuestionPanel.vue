<script setup lang="ts">
import QuestionReader from "../reader/QuestionReader.vue";
import type { ChatQuestionPage } from "@generated/types/questions";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * The panel beside a chat that reads one question put in it and answers it.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<ChatQuestionPage, "record" | "question">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <QuestionReader :reader="record" v-bind="partsOf(props)" :question="question" />
</template>
