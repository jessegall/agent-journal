<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { AutomationExampleData } from "@generated/types/automation";

/**
 * An example of an automation: its icon, its name, what it is for, and under it when it runs, what it does and the
 * integration it needs.
 */

// ----------[ Setup ]----------

defineProps<{
    example: AutomationExampleData;
}>();

const TONES: Record<AutomationExampleData["tone"], string> = {
    red: "text-danger-text",
    orange: "text-sx-key",
    yellow: "text-tone-warn",
    blue: "text-tone-work",
    cyan: "text-tone-commit",
    violet: "text-sx-lit",
    teal: "text-tone-subagent",
    green: "text-tone-good",
};
</script>

<template>
    <BaseButton
        class="flex min-w-0 flex-col items-start rounded-card border border-border bg-raised px-3.5 pt-3.5 pb-3 text-left text-text transition-colors hover:border-border-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:pointer-events-none disabled:opacity-60"
        :data-automation-example="example.key"
    >
        <Icon :name="example.icon" :size="16" :class="TONES[example.tone]" />
        <span class="mt-2.5 text-body leading-4.5 font-medium">{{ example.name }}</span>
        <span class="mt-px text-small leading-4.5 text-text-3">{{ example.line }}</span>
        <span class="mt-2.5 flex w-full min-w-0 items-center gap-1.5 text-small whitespace-nowrap text-text-3">
            <Icon :name="example.whenIcon" :size="13" />
            {{ example.when }}
            <Icon name="arrow" :size="12" class="mx-px text-text-4" />
            <Icon :name="example.actionIcon" :size="13" />
            <span class="truncate">{{ example.action }}</span>
            <template v-if="example.service">
                <span class="ml-auto inline-flex items-center gap-1.5" data-example-service>
                    <Icon name="connections" :size="13" />
                    {{ example.service }}
                </span>
            </template>
        </span>
    </BaseButton>
</template>
