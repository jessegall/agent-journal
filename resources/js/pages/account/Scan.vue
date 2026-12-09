<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import QrCode from "@components/display/QrCode.vue";
import Field from "@components/form/Field.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { SLIDE_BACK_FLASH } from "@/layouts/setupSlide";
import { twoStep } from "@/routes/account-setup";
import { confirm } from "@/routes/two-factor";
import type { AccountScanPage } from "@generated/types/core";

/**
 * Turning on two-step sign-in: the code to scan and the key beside it, then the app's six-digit code; Turn on checks
 * it and shows the backup codes, and a code that did not work says so under the field.
 */
defineProps<AccountScanPage>();

const form = useForm({ code: "" });

function goBack(): void {
    router.visit(twoStep().url, { flash: SLIDE_BACK_FLASH });
}

function check(): void {
    form.post(confirm().url, { errorBag: "confirmTwoFactorAuthentication" });
}
</script>

<template>
    <SetupPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="checkingLabel"
        @back="goBack"
        @primary="check"
    >
        <div class="flex items-center gap-5" data-account-scan>
            <QrCode :svg="qrCode" :label="qrCodeLabel" />
            <div class="flex flex-col gap-1.5 text-small text-text-3">
                <span>{{ keyLine }}</span>
                <span class="font-mono text-field tracking-[0.04em] text-text" data-account-key>{{ key }}</span>
            </div>
        </div>
        <Field
            v-model="form.code"
            :label="codeLabel"
            :error="form.errors.code ? refusedCode : undefined"
            :maxlength="6"
            :disabled="form.processing"
            code
            data-account-code
        />
    </SetupPageLayout>
</template>
