<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";

/**
 * Asks for a sentence, from which an agent fills in the form below it. While it drafts, the sentence stays as it is and
 * Stop takes the place of Draft.
 */

// ----------[ Setup ]----------

defineProps<{
    isDrafting: boolean;
    refusal?: string | null;
}>();

const emit = defineEmits<{
    draft: [];
    stop: [];
}>();

const sentence = defineModel<string>({ required: true });

const LABEL = translate("core.frontend.dialog.creation.describe_it_in_a");
const PLACEHOLDER = translate("core.frontend.dialog.creation.an_agent_fills_the");
const DRAFT = translate("core.frontend.dialog.creation.draft");
const STOP = translate("core.frontend.dialog.creation.stop");
</script>

<template>
    <form
        class="mx-4 mt-3 rounded-field bg-hover pr-2 pl-3 focus-within:outline-2 focus-within:outline-focus"
        data-creation-draft
        @submit.prevent="emit('draft')"
    >
        <div class="flex h-11 items-center gap-2">
            <template v-if="isDrafting"><Spinner /></template>
            <Input
                v-model="sentence"
                bare
                class="min-w-0 flex-1"
                :aria-label="LABEL"
                :placeholder="PLACEHOLDER"
                :readonly="isDrafting"
                data-creation-sentence
            />
            <template v-if="isDrafting">
                <SecondaryButton size="small" data-creation-draft-stop @click="emit('stop')">
                    {{ STOP }}
                </SecondaryButton>
            </template>
            <template v-else>
                <SecondaryButton type="submit" size="small" :disabled="sentence.trim() === ''" data-creation-draft-send>
                    {{ DRAFT }}
                </SecondaryButton>
            </template>
        </div>
        <template v-if="refusal">
            <p class="m-0 pb-2.5 text-small text-danger-text" role="alert" data-creation-draft-refusal>{{ refusal }}</p>
        </template>
    </form>
</template>
