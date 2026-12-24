<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import QuietLine from "@components/list/QuietLine.vue";
import type { AutomationOfferData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { openDraft } from "../../openAutomation";
import { saidDraft, suggestionOf } from "./automationDraft";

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
        : saidDraft(props.words, speaker.value?.value ?? null),
);

// ----------[ Methods ]----------

function take(): void {
    const taken = draft.value;

    if (taken === null) return;

    emit("taken");
    openDraft(props.offer, taken);
}
</script>

<template>
    <template v-if="draft">
        <QuietLine
            v-if="message === null"
            icon="bolt"
            :text="translate('automation.frontend.chat.make')"
            class="mx-4"
            data-make-automation
            @click="take"
        />
        <SecondaryButton
            v-else
            size="small"
            class="shadow-pop pointer-coarse:h-11"
            data-automate-selection
            @mousedown.prevent
            @click="take"
        >
            {{ translate("automation.frontend.chat.when_this_is_said") }}
        </SecondaryButton>
    </template>
</template>
