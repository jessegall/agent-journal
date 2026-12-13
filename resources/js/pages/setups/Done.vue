<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { DoneSetupPage } from "@generated/types/core";

/**
 * The last step of the first account: a green check above the greeting, and the way on to a project.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<DoneSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="router.visit(props.nextHref)">
        <template #mark>
            <OutcomeMark tone="good" large data-setup-done-mark><Icon name="tick" :size="22" /></OutcomeMark>
        </template>
    </SetupStepPageLayout>
</template>
