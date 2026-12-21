<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import FieldNote from "@components/form/FieldNote.vue";
import Textarea from "@components/form/Textarea.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { QuestionAnswerData } from "@generated/types/questions";
import { translate } from "@shared/translate";
import { answerOf } from "../questionAnswer";
import QuestionChoices from "./QuestionChoices.vue";

/**
 * A question to answer: why it is asked, then the answers it offers and a field for one in own words, or the answer once
 * given.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    question: QuestionAnswerData;
}>();

const emit = defineEmits<{
    changed: [];
}>();

const HAS_CHOICES = props.question.choices.length > 0;
const ANSWER_PLACEHOLDER = translate(
    HAS_CHOICES
        ? "questions.frontend.exports.card_body.own_words"
        : "questions.frontend.exports.card_body.write_your_answer",
);
const SEVERAL_NOTE = translate("questions.frontend.exports.card_body.several");
const ANSWER_LABEL = translate("questions.frontend.exports.card_body.answer");

// ----------[ State ]----------

const chosen = ref<string[]>([]);
const words = ref("");

const form = useForm({
    answer: "",
});

// ----------[ Computed ]----------

const given = computed(() => answerOf(chosen.value, words.value));

// ----------[ Methods ]----------

function answer(): void {
    form.answer = given.value;
    form.post(props.question.answerUrl, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.reset();
            chosen.value = [];
            words.value = "";
            emit("changed");
        },
    });
}
</script>

<template>
    <p class="mb-3 text-body whitespace-pre-wrap text-text-2" v-text="question.context" />
    <template v-if="question.isOpen">
        <form class="flex flex-col gap-2" data-question-answer-form @submit.prevent="answer">
            <template v-if="HAS_CHOICES">
                <QuestionChoices
                    v-model="chosen"
                    :label="ANSWER_LABEL"
                    :choices="question.choices"
                    :takes-several="question.takesSeveral"
                />
                <template v-if="question.takesSeveral">
                    <FieldNote tone="hint">{{ SEVERAL_NOTE }}</FieldNote>
                </template>
            </template>
            <Textarea v-model="words" :rows="2" :placeholder="ANSWER_PLACEHOLDER" :aria-label="ANSWER_PLACEHOLDER" />
            <template v-if="form.errors.answer">
                <FieldNote tone="error">{{ form.errors.answer }}</FieldNote>
            </template>
            <PrimaryButton
                type="submit"
                size="small"
                class="self-end"
                :pending="form.processing"
                :disabled="given === ''"
            >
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
