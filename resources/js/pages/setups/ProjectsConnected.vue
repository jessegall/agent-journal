<script setup lang="ts">
import Button from "@components/button/Button.vue";
import ResourceItem from "@components/list/ResourceItem.vue";
import type { ProjectsConnectedPage } from "@generated/types/setups";
import BoxedList from "@components/list/BoxedList.vue";
import SetupStepLayout from "@/layouts/SetupStepLayout.vue";
import { chooseSetupStep } from "@components/setups/setupChoice";

/**
 * The step after a project is connected: the projects the journal has now, a way to connect another, and the way on.
 */
defineProps<ProjectsConnectedPage>();
</script>

<template>
    <SetupStepLayout :cursor="cursor" :layout="layout">
        <BoxedList :items="projectChoices" :key-of="(choice) => choice.id" data-setup-projects>
            <template #default="{ item: choice }"><ResourceItem :item="choice.item" /></template>
        </BoxedList>
        <template #actions>
            <Button variant="ghost" data-setup-another @click="chooseSetupStep(cursor, anotherChoice)">{{
                anotherLabel
            }}</Button>
        </template>
    </SetupStepLayout>
</template>
