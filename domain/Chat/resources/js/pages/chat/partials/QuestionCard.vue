<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Card from "@components/layout/Card.vue";
import Icon from "@components/icon/Icon.vue";
import Textarea from "@components/form/Textarea.vue";
import type { QuestionEntryData } from "@generated/types/chat";
import { replyToQuestion as answerRoute } from "@generated/routes/chat";

/**
 * A question asked in the chat, as one card: its text, and for its target while it is open the choices in order or a
 * field for an open answer; once answered, the answer in the same card.
 */
const props = defineProps<{
    question: QuestionEntryData;
    // Who asked it, as the card names them.
    askedBy: string;
    time: string;
    conversationProp: string;
}>();

const form = useForm({ questionId: props.question.id, answer: "" });

function send(answer: string): void {
    if (answer.trim() === "" || form.processing) {
        return;
    }

    form.questionId = props.question.id;
    form.answer = answer;
    form.submit(answerRoute(), {
        errorBag: `question:${form.questionId}`,
        preserveScroll: true,
        preserveState: true,
        only: [props.conversationProp],
    });
}
</script>

<template>
    <Card
        padding="sm"
        class="flex w-full max-w-[92%] flex-col gap-2 self-start"
        :aria-label="`Question from ${askedBy}`"
    >
        <span class="flex items-start gap-2.5">
            <Icon name="question" :size="16" class="mt-0.5 flex-none text-text-3" />
            <span class="min-w-0 flex-1">
                <span class="block text-body whitespace-pre-wrap text-text">{{ question.text }}</span>
                <small class="block text-badge text-text-3">Question from {{ askedBy }} · {{ time }}</small>
            </span>
        </span>
        <template v-if="question.answer !== null">
            <p class="text-body whitespace-pre-wrap text-text-2">
                <b class="font-medium">Answer:</b> {{ question.answer }}
            </p>
        </template>
        <template v-else-if="question.canAnswer && question.type === 'choice'">
            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Choices">
                <template v-for="option in question.options" :key="option">
                    <Button size="small" variant="bordered" :disabled="form.processing" @click="send(option)">
                        {{ option }}
                    </Button>
                </template>
            </div>
        </template>
        <template v-else-if="question.canAnswer">
            <form class="flex flex-col gap-1.5" @submit.prevent="send(form.answer)">
                <Textarea v-model="form.answer" :rows="2" aria-label="Your answer" />
                <Button
                    size="small"
                    variant="bordered"
                    type="submit"
                    class="self-end"
                    :disabled="form.processing || form.answer.trim() === ''"
                >
                    Answer
                </Button>
            </form>
        </template>
        <template v-else>
            <span class="text-small text-text-3">Waiting for an answer</span>
        </template>
        <p v-if="question.canAnswer && question.answer === null && form.errors.answer" role="alert" class="text-small text-danger">
            {{ form.errors.answer }}
        </p>
    </Card>
</template>
