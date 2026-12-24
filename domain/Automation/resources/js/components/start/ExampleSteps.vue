<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { AutomationExampleData } from "@generated/types/automation";

/**
 * When an example runs and what it does then, on one line.
 */

// ----------[ Setup ]----------

defineProps<{
    example: AutomationExampleData;
}>();
</script>

<template>
    <span class="flex min-w-0 items-center gap-1.5 text-small whitespace-nowrap text-text-3">
        <Icon :name="example.whenIcon" :size="13" />
        {{ example.when }}
        <Icon name="arrow" :size="12" class="mx-px text-text-4" />
        <Icon :name="example.actionIcon" :size="13" />
        <span class="truncate">{{ example.action }}</span>
        <slot />
    </span>
</template>
