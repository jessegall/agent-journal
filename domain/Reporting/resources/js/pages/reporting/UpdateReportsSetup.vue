<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import Button from "@components/button/Button.vue";
import Chip from "@components/display/Chip.vue";
import { finishSetup as finish, switchSettingsGroup } from "@shared/setupRoutes";
import type { UpdateReportsSetupPage } from "@generated/types/reporting";

/**
 * The update reports setup: what the reporter does, a switch that turns it on, and the button that finishes.
 */
const props = defineProps<UpdateReportsSetupPage>();

function turnOn(): void {
    const switchValues = {
        owner: props.reporter.owner,
        group: props.reporter.group,
        revision: props.reporter.revision,
        enabled: true,
    };
    router.post(switchSettingsGroup().url, switchValues, { preserveScroll: true });
}

function finishSetup(): void {
    router.post(finish(props.cursor.runId).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" @act="finishSetup">
        <template #mark><Chip data-setup-new>{{ newLabel }}</Chip></template>
        <template v-if="reporter.isOn">
            <p class="text-small text-text-2" data-reporter-on>{{ onLine }}</p>
        </template>
        <template v-else>
            <Button variant="bordered" data-reporter-turn-on @click="turnOn">{{ turnOnLabel }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
