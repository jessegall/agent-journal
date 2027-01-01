<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from "vue";
import DangerButton from "@components/button/DangerButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Textarea from "@components/form/Textarea.vue";
import { translate } from "@shared/translate";

/**
 * Accept and Deny for what a question shows. Deny opens a field for the reason, which it asks for.
 */

// ----------[ Setup ]----------

defineProps<{
    isReady: boolean;
    isSending: boolean;
    error?: string;
}>();

defineSlots<{
    leading?: () => unknown;
}>();

const emit = defineEmits<{
    accept: [];
    deny: [];
}>();

const reason = defineModel<string>("reason", { required: true });

// ----------[ State ]----------

const isDenying = ref(false);
const field = useTemplateRef<HTMLElement>("field");

// ----------[ Methods ]----------

async function startDenying(): Promise<void> {
    isDenying.value = true;
    await nextTick();
    field.value?.querySelector("textarea")?.focus();
}
</script>

<template>
    <form v-if="isDenying" ref="field" class="flex flex-col gap-2" data-question-denial @submit.prevent="emit('deny')">
        <label class="flex flex-col gap-1 text-small text-text-2">
            {{ translate("questions.frontend.exports.card_body.reason") }}
            <Textarea v-model="reason" class="field-sizing-content resize-none! min-h-8.5! py-1.5!" :rows="1" />
        </label>
        <FieldNote v-if="error" tone="error">{{ error }}</FieldNote>
        <div class="flex justify-end gap-2">
            <SecondaryButton size="small" @click="isDenying = false">
                {{ translate("core.frontend.words.cancel") }}
            </SecondaryButton>
            <DangerButton type="submit" size="small" :pending="isSending" :disabled="reason.trim() === ''">
                {{ translate("questions.frontend.exports.card_body.deny") }}
            </DangerButton>
        </div>
    </form>
    <div v-else class="flex flex-col gap-2">
        <FieldNote v-if="error" tone="error">{{ error }}</FieldNote>
        <div class="flex items-center justify-end gap-2" data-question-verdict>
            <span class="mr-auto min-w-0"><slot name="leading" /></span>
            <SecondaryButton size="small" data-question-deny @click="startDenying">
                {{ translate("questions.frontend.exports.card_body.deny") }}
            </SecondaryButton>
            <PrimaryButton
                size="small"
                :pending="isSending"
                :disabled="!isReady"
                data-question-accept
                @click="emit('accept')"
            >
                {{ translate("questions.frontend.exports.card_body.accept") }}
            </PrimaryButton>
        </div>
    </div>
</template>
