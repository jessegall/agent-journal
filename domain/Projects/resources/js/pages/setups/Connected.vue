<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import TickedList from "@components/list/TickedList.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { ProjectsConnectedSetupPage } from "@generated/types/projects";

/**
 * The projects connected so far, with the way to another one and Continue to the accounts step.
 */
const props = defineProps<Required<ProjectsConnectedSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="router.visit(props.nextHref)">
        <template #header>
            <Button variant="ghost" size="sm" data-setup-skip @click="router.post(props.skipHref, { change: 'skip' })">{{ skipLabel }}</Button>
        </template>
        <TickedList :names="projectNames" />
        <template #actions>
            <Button variant="ghost" data-setup-another @click="router.visit(props.anotherHref)">{{ anotherLabel }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
