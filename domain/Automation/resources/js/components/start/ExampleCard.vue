<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { AutomationExampleData } from "@generated/types/automation";
import ExampleService from "./ExampleService.vue";
import ExampleSteps from "./ExampleSteps.vue";
import { TONE_CLASSES } from "./exampleTones";

/**
 * An example of an automation: its icon, its name, what it is for, and under it when it runs, what it does and the
 * integration it needs.
 */

// ----------[ Setup ]----------

defineProps<{
    example: AutomationExampleData;
}>();
</script>

<template>
    <BaseButton
        class="flex min-w-0 flex-col items-start rounded-card border border-border bg-raised px-3.5 pt-3.5 pb-3 text-left text-text transition-colors hover:border-border-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:pointer-events-none disabled:opacity-60"
        :data-automation-example="example.key"
    >
        <Icon :name="example.icon" :size="16" :class="TONE_CLASSES[example.tone]" />
        <span class="mt-2.5 text-body leading-4.5 font-medium">{{ example.name }}</span>
        <span class="mt-px text-small leading-4.5 text-text-3">{{ example.line }}</span>
        <ExampleSteps :example="example" class="mt-2.5 w-full">
            <template v-if="example.service">
                <ExampleService :service="example.service" :icon="example.serviceIcon" class="ml-auto" />
            </template>
        </ExampleSteps>
    </BaseButton>
</template>
