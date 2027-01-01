<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, inject, ref, watch } from "vue";
import FieldNote from "@components/form/FieldNote.vue";
import Textarea from "@components/form/Textarea.vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import type { QuestionAnswerData } from "@generated/types/questions";
import { translate } from "@shared/translate";
import { recordCardOpenKey } from "@shared/recordCardOpen";
import { answerOf, chosenIn, isPressed, typedAnswers } from "../questionAnswer";
import QuestionChoices from "./QuestionChoices.vue";
import QuestionJudging from "./shown/QuestionJudging.vue";
import ShownThings from "./shown/ShownThings.vue";

/**
 * A question to answer: why it is asked, the answers it offers and a field for one in own words, of which one is sent.
 * A few short choices are buttons, and one press answers. Once it is closed the answers are locked, with the chosen one
 * marked, the answer and who gave it, and the words that were typed but not sent.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    question: QuestionAnswerData;
    isInCard?: boolean;
}>();

const emit = defineEmits<{
    changed: [];
}>();

const HAS_CHOICES = props.question.choices.length > 0;
const IS_PRESSED = isPressed(props.question);

const ANSWER_PLACEHOLDER = translate(
    HAS_CHOICES
        ? "questions.frontend.exports.card_body.own_words"
        : "questions.frontend.exports.card_body.write_your_answer",
);

const SEVERAL_NOTE = translate("questions.frontend.exports.card_body.several");
const ANSWER_LABEL = translate("questions.frontend.exports.card_body.answer");
const NOT_SENT_LABEL = translate("questions.frontend.exports.card_body.not_sent");
const VERSION_LABEL = translate("questions.frontend.exports.card_body.version");

// ----------[ State ]----------

const chosen = ref<string[]>([]);
const isReady = ref(false);
const looked = ref(props.question.version);

const form = useForm({
    answer: "",
    version: 1,
});

const judgement = useForm({
    verdict: "accepted" as "accepted" | "denied",
    version: 1,
    answer: "",
});

// ----------[ Composables ]----------

const isCardOpen = inject(recordCardOpenKey, ref(true));

// ----------[ Computed ]----------

const words = computed({
    get: () => typedAnswers.get(props.question.answerUrl) ?? "",
    set: (written: string) => typedAnswers.set(props.question.answerUrl, written),
});

const locked = computed(() => chosenIn(props.question));
const unsent = computed(() => (words.value.trim() === props.question.answer ? "" : words.value.trim()));
const given = computed(() => answerOf(chosen.value, words.value));
const earlier = computed(() => props.question.earlier.find(({ number }) => number === looked.value));

const versions = computed(() => [
    { value: props.question.version, label: props.question.versionLabel },
    ...props.question.earlier.map(({ number, label }) => ({ value: number, label })),
]);

const things = computed(() => earlier.value?.shows ?? props.question.shows);

const shownAs = computed(() => {
    if (earlier.value) return "earlier";
    if (!props.question.isOpen) return "closed";

    if (props.question.isJudged) return "judging";

    return IS_PRESSED ? "pressed" : "form";
});

// ----------[ Watchers ]----------

watch(words, dropChoices);

watch(
    () => props.question.version,
    (version) => (looked.value = version),
);

watch(chosen, dropWords);

// ----------[ Methods ]----------

function dropChoices(written: string): void {
    if (written !== "") chosen.value = [];
}

function dropWords(choices: string[]): void {
    if (choices.length > 0) words.value = "";
}

function answer(): void {
    send(given.value);
}

function judge(verdict: "accepted" | "denied"): void {
    judgement.verdict = verdict;
    judgement.version = props.question.version;
    judgement.answer = verdict === "denied" ? words.value.trim() : "";
    judgement
        .transform(({ answer, ...sent }) => (answer === "" ? sent : { ...sent, answer }))
        .post(props.question.answerUrl, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                words.value = "";
                emit("changed");
            },
            onError: (errors) => {
                if ("closed" in errors) emit("changed");
            },
        });
}

function send(chosenAnswer: string): void {
    form.answer = chosenAnswer;
    form.version = props.question.version;
    form.post(props.question.answerUrl, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.reset();
            chosen.value = [];
            words.value = "";
            emit("changed");
        },
        onError: (errors) => {
            if ("closed" in errors) emit("changed");
        },
    });
}
</script>

<template>
    <p class="mb-3 text-body whitespace-pre-wrap text-text-2" v-text="question.context" />
    <ShownThings
        v-if="things.length > 0"
        :key="looked"
        :shows="things"
        :is-in-card="isInCard"
        @ready="isReady = $event"
    />
    <SwitchCase :value="shownAs">
        <template #earlier>
            <p
                v-if="earlier?.reason"
                class="border-l-2 border-line pl-2 text-body whitespace-pre-wrap text-text"
                data-question-earlier-reason
                v-text="earlier.reason"
            />
            <p v-if="earlier?.deniedBy" class="mt-1.5 text-small text-text-3">{{ earlier.deniedBy }}</p>
            <QuietSelect v-model="looked" class="mt-2" :label="VERSION_LABEL" :options="versions" />
        </template>
        <template #judging>
            <QuestionJudging
                v-model:reason="words"
                :data-tall-card="isCardOpen || undefined"
                :is-ready="isReady"
                :is-sending="judgement.processing"
                :error="Object.values(judgement.errors)[0]"
                @accept="judge('accepted')"
                @deny="judge('denied')"
            >
                <template v-if="question.earlier.length > 0" #leading>
                    <QuietSelect v-model="looked" :label="VERSION_LABEL" :options="versions" />
                </template>
            </QuestionJudging>
        </template>
        <template #pressed>
            <div class="flex flex-wrap justify-end gap-2" role="group" :aria-label="ANSWER_LABEL" data-question-buttons>
                <template v-for="choice in question.choices" :key="choice.label">
                    <SecondaryButton
                        size="touch"
                        :pending="form.processing && form.answer === choice.label"
                        :disabled="form.processing"
                        :data-question-choice="choice.label"
                        @click="send(choice.label)"
                    >
                        {{ choice.label }}
                    </SecondaryButton>
                </template>
            </div>
            <template v-if="form.errors.answer">
                <FieldNote tone="error" class="mt-2">{{ form.errors.answer }}</FieldNote>
            </template>
        </template>
        <template #form>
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
                <Textarea
                    v-model="words"
                    class="field-sizing-content resize-none! min-h-8.5! py-1.5! @max-[480px]:min-h-11! @max-[480px]:py-2.5! @max-[480px]:text-title!"
                    :rows="1"
                    :placeholder="ANSWER_PLACEHOLDER"
                    :aria-label="ANSWER_PLACEHOLDER"
                />
                <template v-if="form.errors.answer">
                    <FieldNote tone="error">{{ form.errors.answer }}</FieldNote>
                </template>
                <PrimaryButton
                    type="submit"
                    size="small"
                    class="self-end @max-[480px]:h-10"
                    :pending="form.processing"
                    :disabled="given === ''"
                >
                    {{ ANSWER_LABEL }}
                </PrimaryButton>
            </form>
        </template>
        <template #default>
            <QuietSelect
                v-if="question.earlier.length > 0"
                v-model="looked"
                class="mb-2"
                :label="VERSION_LABEL"
                :options="versions"
            />
            <template v-if="HAS_CHOICES">
                <QuestionChoices
                    :model-value="locked"
                    :label="ANSWER_LABEL"
                    :choices="question.choices"
                    :takes-several="question.takesSeveral"
                    is-locked
                    class="mb-2"
                />
            </template>
            <template v-if="question.answer">
                <p
                    class="border-l-2 border-line pl-2 text-body whitespace-pre-wrap text-text"
                    data-question-answer
                    v-text="question.answer"
                />
            </template>
            <template v-if="question.answererName && question.answeredBy">
                <p class="mt-1.5 flex items-center gap-1.5 text-small text-text-3" data-question-answered-by>
                    <ActorAvatar :name="question.answererName" />
                    {{ question.answeredBy }}
                </p>
            </template>
            <template v-if="unsent">
                <p class="mt-2 text-small text-text-3">{{ NOT_SENT_LABEL }}</p>
                <p class="text-body whitespace-pre-wrap text-text-2 select-text" data-question-unsent v-text="unsent" />
            </template>
        </template>
    </SwitchCase>
</template>
