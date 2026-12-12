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
const REPLY_PLACEHOLDER = "Write your answer";
const REPLY_LABEL = "Answer";

const form = useForm({ reply: "" });

function reply(): void {
    form.post(props.question.replyUrl, { preserveScroll: true, onSuccess: () => form.reset() });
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
            <form class="flex flex-col gap-2" data-chat-question-form @submit.prevent="reply">
                <Textarea
                    v-model="form.reply"
                    :rows="2"
                    :placeholder="REPLY_PLACEHOLDER"
                    :aria-label="REPLY_PLACEHOLDER"
                />
                <template v-if="form.errors.reply">
                    <FieldError>{{ form.errors.reply }}</FieldError>
                </template>
                <Button type="submit" size="small" variant="primary" class="self-end" :pending="form.processing">
                    {{ REPLY_LABEL }}
                </Button>
            </form>
        </template>
        <template v-else-if="question.reply !== null">
            <p class="border-l-2 border-line pl-2 text-body whitespace-pre-wrap text-text" data-chat-question-reply>
                {{ question.reply }}
            </p>
        </template>
    </article>
</template>
