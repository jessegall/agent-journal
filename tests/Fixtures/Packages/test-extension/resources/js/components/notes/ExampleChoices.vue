<script setup lang="ts">
import QuestionChoices from "@domain/questions/exports/QuestionChoices.vue";
import type { QuestionChoiceData } from "@generated/types/questions";

defineProps<{
    label: string;
    choices: QuestionChoiceData[];
    takesSeveral: boolean;
}>();

const chosen = defineModel<string[]>({ required: true });
</script>

<template>
    <QuestionChoices v-model="chosen" :label="label" :choices="choices" :takes-several="takesSeveral" />
</template>
