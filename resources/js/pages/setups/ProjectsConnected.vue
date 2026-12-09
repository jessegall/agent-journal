<script setup lang="ts">
import Button from "@components/button/Button.vue";
import MarkedResourceItem from "@components/list/MarkedResourceItem.vue";
import type { ProjectsConnectedPage } from "@generated/types/setups";
import BoxedList from "@components/list/BoxedList.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { chooseSetupStep } from "@components/setups/setupChoice";

/**
 * The step after a project is connected: the projects the journal has now, each ticked as connected, a way to
 * connect another, and the way on.
 */
defineProps<ProjectsConnectedPage>();
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout">
        <BoxedList :items="projectChoices" :key-of="(choice) => choice.id" data-setup-projects>
            <template #default="{ item: choice }"
                ><MarkedResourceItem :item="choice.item" :done-label="connectedLabel"
            /></template>
        </BoxedList>
        <template #actions>
            <Button variant="ghost" data-setup-another @click="chooseSetupStep(cursor, anotherChoice)">{{
                anotherLabel
            }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
