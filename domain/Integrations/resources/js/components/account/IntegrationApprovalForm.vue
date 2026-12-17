<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import { dialogPageClose } from "@shared/dialogPage";
import type { IntegrationApprovalData } from "@generated/types/integrations";

/**
 * What approving an account's reads lets the journal read, and the token that shows it is still the same account.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    approval: IntegrationApprovalData;
}>();

defineOptions({
    inheritAttrs: false,
});

const CLOSE_DIALOG = dialogPageClose();

// ----------[ State ]----------

const form = useForm({
    token: "",
}).dontRemember("token");

// ----------[ Methods ]----------

function approve(): void {
    form.post(props.approval.storeHref, { preserveScroll: true, onFinish: () => form.reset("token") });
}
</script>

<template>
    <form class="flex flex-col gap-4 p-4" data-integration-approval @submit.prevent="approve">
        <p class="m-0 text-field text-text-2">{{ approval.line }}</p>
        <ReaderLines :lines="approval.reads" />
        <p class="m-0 text-small text-text-2">{{ approval.gitLine }}</p>
        <Field
            v-model="form.token"
            :label="approval.tokenLabel"
            :hint="approval.tokenHint"
            :error="form.errors.token"
            code
            secret
            data-integration-approval-token
        />
        <div class="flex justify-end gap-2">
            <GhostButton @click="CLOSE_DIALOG?.()">{{ approval.cancel }}</GhostButton>
            <PrimaryButton type="submit" :pending="form.processing" :disabled="!form.token" data-integration-approve>
                {{ approval.submit }}
            </PrimaryButton>
        </div>
    </form>
</template>
