<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import { dialogPageClose } from "@shared/dialogPage";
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

const CLOSE_DIALOG = dialogPageClose();

// ----------[ State ]----------

const submission = useForm({
    token: "",
}).dontRemember("token");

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
        <div class="flex justify-end gap-2">
            <GhostButton @click="CLOSE_DIALOG?.()">{{ tokenForm.cancel }}</GhostButton>
            <PrimaryButton
                type="submit"
                :pending="submission.processing"
                :disabled="!submission.token"
                data-integration-token-submit
            >
                {{ tokenForm.submit }}
            </PrimaryButton>
        </div>
    </form>
</template>
