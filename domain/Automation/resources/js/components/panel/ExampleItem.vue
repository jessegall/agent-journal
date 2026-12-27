<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { AutomationExampleData } from "@generated/types/automation";
import ExampleService from "../start/ExampleService.vue";
import ExampleSteps from "../start/ExampleSteps.vue";
import { TONE_CLASSES } from "../start/exampleTones";
import PanelItem from "../display/PanelItem.vue";

/**
 * An example of an automation on one line of the panel of a chat: its icon, its name, and when it runs and what it does.
 */

// ----------[ Setup ]----------

defineProps<{
    example: AutomationExampleData;
}>();
</script>

<template>
    <PanelItem :name="example.name" :data-automation-example="example.key">
        <template #icon>
            <Icon :name="example.icon" :size="16" class="flex-none" :class="TONE_CLASSES[example.tone]" />
        </template>
        <ExampleSteps :example="example" />
        <template v-if="example.service" #end>
            <ExampleService :service="example.service" :icon="example.serviceIcon" />
        </template>
    </PanelItem>
</template>
