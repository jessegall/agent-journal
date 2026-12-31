<script setup lang="ts">
import StateBadge from "@components/feedback/StateBadge.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { dateTime } from "@shared/format";
import type { AgentContainerItemData } from "@/generated/types/core";

/**
 * One cell of the agent containers list: the container, what it is for and whose it is, its state or when it was made.
 */

// ----------[ Setup ]----------

defineProps<{
    column: string;
    item: AgentContainerItemData;
}>();
</script>

<template>
    <SwitchCase :value="column">
        <template #container>
            <span class="font-mono text-small whitespace-normal text-text">{{ item.container }}</span>
        </template>
        <template #purpose>
            <span class="flex flex-col whitespace-normal">
                <span class="text-small text-text">{{ item.purpose }}</span>
                <span class="text-badge text-text-3">{{ item.owner }}</span>
            </span>
        </template>
        <template #status>
            <StateBadge :label="item.statusLabel" :tone="item.isRunning ? 'good' : 'danger'" />
        </template>
        <template #since>
            <span class="text-small text-text-2">{{ dateTime(item.createdAt) }}</span>
        </template>
    </SwitchCase>
</template>
