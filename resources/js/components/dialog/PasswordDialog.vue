<script setup lang="ts">
import { ref, useId, watch } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import { passwordPrompt } from "@shared/passwordPrompt";
import { translate } from "@shared/translate";

/**
 * Asks for the password of the user when an action needs it first, whichever page, form or menu started it.
 */

// ----------[ State ]----------

const password = ref("");

// ----------[ Composables ]----------

const { shown } = passwordPrompt;
const FORM_ID = useId();

// ----------[ Watchers ]----------

watch(() => [shown.value?.question.id, shown.value?.refusal], empty);

// ----------[ Methods ]----------

function empty(): void {
    password.value = "";
}

function confirm(): void {
    if (password.value !== "") void passwordPrompt.confirm(password.value);
}

function cancel(): void {
    passwordPrompt.cancel();
}
</script>

<template>
    <template v-if="shown">
        <AlertDialog
            :key="shown.question.id"
            open
            :title="shown.question.title"
            :description="shown.question.action"
            @close="cancel"
        >
            <form :id="FORM_ID" class="px-4 pt-3.5" data-password-form @submit.prevent="confirm">
                <Field
                    v-model="password"
                    :label="shown.question.passwordLabel"
                    :error="shown.refusal ?? undefined"
                    :readonly="shown.isSending"
                    secret
                    autocomplete="current-password"
                />
            </form>
            <template #footer>
                <GhostButton data-password-cancel :disabled="shown.isSending" @click="cancel">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
                <PrimaryButton type="submit" :form="FORM_ID" :pending="shown.isSending" data-password-confirm>
                    {{ shown.question.submit }}
                </PrimaryButton>
            </template>
        </AlertDialog>
    </template>
</template>
