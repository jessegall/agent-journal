<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ExtraSecuritySetupPage } from "@generated/types/core";

/**
 * The offer of two-step sign-in: Not now goes on without it, Turn it on makes its secret and shows the code to scan.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ExtraSecuritySetupPage>>();

// ----------[ State ]----------

const form = useForm({});

// ----------[ Methods ]----------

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
