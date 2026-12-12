<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { ConnectProjectSetupPage } from "@generated/types/projects";

/**
 * Where the project is: the folder card makes the project and shows its command, the GitHub card opens the projects.
 */
const props = defineProps<Required<ConnectProjectSetupPage>>();

function choose(option: { choice: string }): void {
    if (option.choice === "local") {
        router.visit(props.localHref);

        return;
    }

    router.visit(props.githubHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @option="choose">
        <template #header>
            <Button variant="ghost" size="sm" data-setup-skip @click="router.post(props.skipHref, { change: 'skip' })">{{ skipLabel }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
