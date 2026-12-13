<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { ReadySetupPage } from "@generated/types/projects";

/**
 * The setup's last step: the success mark above the greeting, and Finish setup to the journal.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ReadySetupPage>>();
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        @primary="router.post(props.nextHref, { change: 'complete' })"
    >
        <template #mark>
            <OutcomeMark tone="success" large data-setup-ready-mark><Icon name="tick" :size="22" /></OutcomeMark>
        </template>
    </SetupStepPageLayout>
</template>
