<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Textarea from "@components/form/Textarea.vue";
import FieldError from "@components/form/FieldError.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatQuestionData } from "@generated/types/chat";

/**
 * A question an agent asked in the chat, as a card: what it asks and why, then a field to answer it in place, or the
 * answer once given.
 */
const props = defineProps<{ question: ChatQuestionData }>();

// The words of the card's own parts.
const QUESTION_LABEL = "Question";
const ANSWER_PLACEHOLDER = "Write your answer";
const ANSWER_LABEL = "Answer";

const form = useForm({ answer: "" });

function answer(): void {
    form.post(props.question.answerUrl, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <article class="flex flex-col gap-2 self-start rounded-field border border-line bg-bg-2 p-3" data-chat-question>
        <p class="flex items-center gap-1.5 text-small text-text-3">
            <Icon name="question" :size="14" />
            <span>{{ QUESTION_LABEL }} {{ question.number }}</span>
        </p>
        <p class="text-body font-medium text-text">{{ question.title }}</p>
        <p class="text-body whitespace-pre-wrap text-text-2">{{ question.context }}</p>
        <template v-if="question.isOpen">
            <form class="flex flex-col gap-2" data-chat-question-form @submit.prevent="answer">
                <Textarea
                    v-model="form.answer"
                    :rows="2"
                    :placeholder="ANSWER_PLACEHOLDER"
                    :aria-label="ANSWER_PLACEHOLDER"
                />
                <template v-if="form.errors.answer">
                    <FieldError>{{ form.errors.answer }}</FieldError>
                </template>
                <Button type="submit" size="small" variant="primary" class="self-end" :pending="form.processing">
                    {{ ANSWER_LABEL }}
                </Button>
            </form>
        </template>
        <template v-else-if="question.answer !== null">
            <p class="border-l-2 border-line pl-2 text-body whitespace-pre-wrap text-text" data-chat-question-answer>
                {{ question.answer }}
            </p>
        </template>
    </article>
</template>
