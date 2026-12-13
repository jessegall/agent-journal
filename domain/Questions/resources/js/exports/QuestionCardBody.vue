<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Textarea from "@components/form/Textarea.vue";
import type { QuestionCardData } from "@generated/types/questions";

/**
 * What stands under a question's title on its card: why it is asked, then a field to answer it in place, or the answer
 * once given.
 */
const props = defineProps<{ card: QuestionCardData }>();
const emit = defineEmits<{ changed: [] }>();

// The words of the card's own parts.
const ANSWER_PLACEHOLDER = "Write your answer";
const ANSWER_LABEL = "Answer";

const form = useForm({ answer: "" });

function answer(): void {
    form.post(props.card.answerUrl, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.reset();
            emit("changed");
        },
    });
}
</script>

<template>
    <p class="text-body whitespace-pre-wrap text-text-2">{{ card.context }}</p>
    <template v-if="card.status === 'waiting'">
        <form class="flex flex-col gap-2" data-question-answer-form @submit.prevent="answer">
            <Textarea
                v-model="form.answer"
                :rows="2"
                :placeholder="ANSWER_PLACEHOLDER"
                :aria-label="ANSWER_PLACEHOLDER"
            />
            <template v-if="form.errors.answer">
                <FieldNote tone="error">{{ form.errors.answer }}</FieldNote>
            </template>
            <Button type="submit" size="small" variant="primary" class="self-end" :pending="form.processing">
                {{ ANSWER_LABEL }}
            </Button>
        </form>
    </template>
    <template v-else-if="card.answer !== null">
        <p class="border-l-2 border-line pl-2 text-body whitespace-pre-wrap text-text" data-question-answer>
            {{ card.answer }}
        </p>
    </template>
</template>
