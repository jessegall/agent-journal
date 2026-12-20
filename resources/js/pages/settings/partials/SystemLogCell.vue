<script setup lang="ts">
import StateBadge from "@components/feedback/StateBadge.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { dateTime } from "@shared/format";
import type { SystemLogItemData } from "@/generated/types/core";

/**
 * One cell of the system log: the severity, the message, how often or when an entry was logged.
 */

// ----------[ Setup ]----------

defineProps<{
    column: string;
    item: SystemLogItemData;
}>();
</script>

<template>
    <SwitchCase :value="column">
        <template #severity><StateBadge :label="item.severityLabel" :tone="item.severityTone" /></template>
        <template #message>
            <span class="line-clamp-1 text-text" :title="item.message">{{ item.message }}</span>
        </template>
        <template #times>
            <span class="text-text-3">{{ item.timesLogged }}</span>
        </template>
        <template #time>
            <span class="whitespace-nowrap text-text-3">{{ dateTime(item.lastLoggedAt) }}</span>
        </template>
    </SwitchCase>
</template>
