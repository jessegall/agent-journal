<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { AppCodeChallengePage, BackupCodeChallengePage } from "@generated/types/core";

/**
 * The two-step code at sign-in: the app's six digits or a saved backup code, with a way to switch between the two.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<AppCodeChallengePage> | Required<BackupCodeChallengePage>>();

// ----------[ State ]----------

const form = useForm<Record<string, string>>({
    [props.codeField]: "",
});

// ----------[ Methods ]----------

function confirm(): void {
    form.post(props.confirmHref, { onError: () => form.reset() });
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="checkingLabel"
        @primary="confirm"
    >
        <Field
            v-model="form[codeField]"
            :label="codeLabel"
            :error="form.errors.code"
            code
            autocomplete="one-time-code"
            autofocus
        />
        <template #leading>
            <GhostButton :disabled="form.processing" data-code-switch @click="router.visit(props.switchHref)">
                {{ switchLabel }}
            </GhostButton>
        </template>
    </SetupStepPageLayout>
</template>
