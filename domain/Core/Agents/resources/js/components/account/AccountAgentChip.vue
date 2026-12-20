<script setup lang="ts">
import ChipButton from "@components/button/ChipButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import type { DriverMarkData, PageLinkData } from "@generated/types/core";

/**
 * One agent at work on an account, under its name: pressing it opens the agent.
 */

// ----------[ Setup ]----------

defineProps<{
    agent: PageLinkData;
    mark: DriverMarkData;
}>();
</script>

<template>
    <ChipButton size="md" shape="pill" :href="agent.href" :title="agent.label">
        <template #leading><DriverMark :mark="mark" :size="12" state="working" /></template>
        <span class="max-w-35 truncate">{{ agent.label }}</span>
    </ChipButton>
</template>
