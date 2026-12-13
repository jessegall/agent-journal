<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import QrCode from "@components/display/QrCode.vue";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { ScanSetupPage } from "@generated/types/core";

/**
 * The code to scan with an authenticator app, its key to type instead, and the six-digit code that turns two-step
 * sign-in on.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ScanSetupPage>>();

// ----------[ State ]----------

const form = useForm({
    code: "",
});

// ----------[ Methods ]----------

function confirm(): void {
    form.post(props.confirmHref, { onError: () => form.reset("code") });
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
        <QrCode :svg="qrCodeSvg" :label="layout.title" />
        <div class="flex flex-col gap-1.5" data-setup-key>
            <span class="text-small text-text-2">{{ keyLine }}</span>
            <span class="font-mono text-field tracking-wide text-text">{{ keyGroups.join(" ") }}</span>
        </div>
        <Field
            v-model="form.code"
            :label="codeLabel"
            :error="form.errors.code"
            code
            autocomplete="one-time-code"
            autofocus
        />
    </SetupStepPageLayout>
</template>
