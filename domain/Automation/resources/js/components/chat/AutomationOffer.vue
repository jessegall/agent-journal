<script setup lang="ts">
import { computed } from "vue";
import QuietLine from "@components/list/QuietLine.vue";
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import type { AutomationOfferData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useAskedAutomation } from "../../composables/useAskedAutomation";
import { startAsked, startDraft } from "../../openAutomation";

/**
 * Offers to make an automation: of a sentence typed in the message field that asks for one, or of words chosen in a
 * message, which it then waits for.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    offer: AutomationOfferData;
    words: string;
    message: { authorId: string } | null;
}>();

const emit = defineEmits<{
    taken: [];
}>();

// ----------[ Composables ]----------

const { isAsked } = useAskedAutomation(
    () => (props.message === null ? props.words : ""),
    () => props.offer,
);

// ----------[ Computed ]----------

const phrase = computed(() => props.words.trim());

const speaker = computed(() => props.offer.speakers.find(({ value }) => value === props.message?.authorId));

const canWaitFor = computed(() => phrase.value !== "" && [...phrase.value].length <= props.offer.phraseLimit);

// ----------[ Methods ]----------

function takeSentence(): void {
    emit("taken");
    startAsked(props.offer, props.words);
}

function takePhrase(): void {
    emit("taken");
    startDraft(props.offer, { trigger: { type: "said", phrase: phrase.value, actorId: speaker.value?.value } });
}
</script>

<template>
    <template v-if="isAsked">
        <QuietLine
            icon="bolt"
            :text="translate('automation.frontend.chat.make')"
            class="mx-4"
            data-make-automation
            @click="takeSentence"
        />
    </template>
    <template v-else-if="message && canWaitFor">
        <ChosenWordsButton
            icon="bolt"
            :label="translate('automation.frontend.chat.words_trigger')"
            data-automate-selection
            @choose="takePhrase"
        />
    </template>
</template>
