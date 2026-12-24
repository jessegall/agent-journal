<script setup lang="ts">
import { computed } from "vue";
import QuietLine from "@components/list/QuietLine.vue";
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import type { AutomationOfferData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { startDraft } from "../../openAutomation";
import { spokenDraft, suggestionOf } from "./automationDraft";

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

// ----------[ Computed ]----------

const speaker = computed(() => props.offer.speakers.find(({ value }) => value === props.message?.authorId));

const draft = computed(() =>
    props.message === null
        ? suggestionOf(props.words, props.offer)
        : spokenDraft(props.words, speaker.value?.value ?? null),
);

// ----------[ Methods ]----------

function take(): void {
    const taken = draft.value;

    if (taken === null) return;

    emit("taken");
    startDraft(props.offer, taken);
}
</script>

<template>
    <template v-if="draft">
        <template v-if="message === null">
            <QuietLine
                icon="bolt"
                :text="translate('automation.frontend.chat.make')"
                class="mx-4"
                data-make-automation
                @click="take"
            />
        </template>
        <template v-else>
            <ChosenWordsButton
                icon="bolt"
                :label="translate('automation.frontend.chat.when_this_is_said')"
                data-automate-selection
                @choose="take"
            />
        </template>
    </template>
</template>
