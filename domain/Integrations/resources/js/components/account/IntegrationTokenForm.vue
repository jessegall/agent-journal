<script setup lang="ts">
import StepButtons from "@components/layout/StepButtons.vue";
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import { useDialog } from "@shared/useDialog";
import type { IntegrationTokenFormData } from "@generated/types/integrations";

/**
 * A token form that says what the token lets the journal read: approving an account's reads, or connecting an account.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tokenForm: IntegrationTokenFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const submission = useForm({
    token: "",
}).dontRemember("token");

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Methods ]----------

function send(): void {
    submission.post(props.tokenForm.storeHref, { preserveScroll: true, onFinish: () => submission.reset("token") });
}
</script>

<template>
    <form class="flex flex-col gap-4 p-4" data-integration-token-form @submit.prevent="send">
        <p class="m-0 text-field text-text-2">{{ tokenForm.line }}</p>
        <ReaderLines :lines="tokenForm.reads" />
        <p class="m-0 text-small text-text-2">{{ tokenForm.note }}</p>
        <Field
            v-model="submission.token"
            :label="tokenForm.tokenLabel"
            :hint="tokenForm.tokenHint"
            :error="submission.errors.token"
            code
            secret
            data-integration-token
        />
        <StepButtons class="ml-auto">
            <GhostButton @click="close">{{ tokenForm.cancel }}</GhostButton>
            <PrimaryButton
                :pending="submission.processing"
                :disabled="!submission.token"
                data-integration-token-submit
                @click="send"
            >
                {{ tokenForm.submit }}
            </PrimaryButton>
        </StepButtons>
    </form>
</template>
