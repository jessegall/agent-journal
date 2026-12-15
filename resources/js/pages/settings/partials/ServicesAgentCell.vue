<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { dateTime } from "@shared/format";
import type { AgentContainerItemData } from "@/generated/types/core";

/**
 * One cell of the agent containers list: the container that opens its log, what it is for and whose it is, its state
 * or when it was made.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    column: string;
    item: AgentContainerItemData;
    isChosen: boolean;
}>();

const emit = defineEmits<{
    pick: [container: string];
}>();

// ----------[ Methods ]----------

function nameClass(): string {
    return props.isChosen ? "font-semibold text-text" : "text-text";
}
</script>

<template>
    <SwitchCase :value="column">
        <template #container>
            <BaseButton class="py-1 text-left" @click="emit('pick', item.container)">
                <span class="font-mono text-small" :class="nameClass()">{{ item.container }}</span>
            </BaseButton>
        </template>
        <template #purpose>
            <span class="flex flex-col">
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
