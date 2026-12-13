<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ExtraSecuritySetupPage } from "@generated/types/core";

/**
 * The offer of two-step sign-in: Not now goes on without it, Turn it on makes its secret and shows the code to scan.
 */
const props = defineProps<Required<ExtraSecuritySetupPage>>();
const form = useForm({});

function turnOn(): void {
    form.post(props.turnOnHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" :is-pending="form.processing" @primary="turnOn">
        <template #actions>
            <GhostButton :disabled="form.processing" data-setup-not-now @click="router.visit(props.notNowHref)">
                {{ notNowLabel }}
            </GhostButton>
        </template>
    </SetupStepPageLayout>
</template>
