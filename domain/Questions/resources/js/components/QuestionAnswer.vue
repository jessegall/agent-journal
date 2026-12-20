<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import FieldNote from "@components/form/FieldNote.vue";
import Textarea from "@components/form/Textarea.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { QuestionAnswerData } from "@generated/types/questions";
import { translate } from "@shared/translate";

/**
 * A question to answer: why it is asked, then a field to answer it in place, or the answer
 * once given.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    question: QuestionAnswerData;
}>();

const emit = defineEmits<{
    changed: [];
}>();

const ANSWER_PLACEHOLDER = translate("questions.frontend.exports.card_body.write_your_answer");
const ANSWER_LABEL = translate("questions.frontend.exports.card_body.answer");

// ----------[ State ]----------

const form = useForm({
    answer: "",
});

// ----------[ Methods ]----------

function answer(): void {
    form.post(props.question.answerUrl, {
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
    <p class="mb-3 text-body whitespace-pre-wrap text-text-2" v-text="question.context" />
    <template v-if="question.isOpen">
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
            <PrimaryButton type="submit" size="small" class="self-end" :pending="form.processing">
                {{ ANSWER_LABEL }}
            </PrimaryButton>
        </form>
    </template>
    <template v-else-if="question.answer">
        <p
            class="border-l-2 border-line pl-2 text-body whitespace-pre-wrap text-text"
            data-question-answer
            v-text="question.answer"
        />
    </template>
</template>
