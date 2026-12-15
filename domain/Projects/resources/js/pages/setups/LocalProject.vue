<script setup lang="ts">
import PageActionHost from "@components/dialog/PageActionHost.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import LocalProjectStep from "../../components/setups/LocalProjectStep.vue";
import type { LocalProjectSetupPage } from "@generated/types/projects";

/**
 * The setup's step with the command that links the project's folder, drawn by the step the add project dialog draws
 * too, with the host that runs the actions of the folder it asks to confirm.
 */

// ----------[ Setup ]----------

defineProps<Required<LocalProjectSetupPage>>();
</script>

<template>
    <PageActionHost>
        <SetupStepPageLayout :header="header" :layout="layout">
            <template #step>
                <LocalProjectStep
                    :layout="layout"
                    :link-command="linkCommand"
                    :is-linked="isLinked"
                    :next-href="nextHref"
                />
            </template>
        </SetupStepPageLayout>
    </PageActionHost>
</template>
