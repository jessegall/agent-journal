<script setup lang="ts">
import ChatAvatar from "../display/ChatAvatar.vue";
import SubagentMark from "../subagent/SubagentMark.vue";
import type { TalkMemberProps } from "./talkMembers";

/**
 * One who writes or reads in a talk between agents: the mark and the name.
 */

// ----------[ Setup ]----------

defineProps<TalkMemberProps & { isQuiet?: boolean }>();
</script>

<template>
    <span class="flex min-w-0 items-center gap-1.5">
        <template v-if="isSubagent"><SubagentMark /></template>
        <template v-else-if="author"><ChatAvatar :author="author" /></template>
        <span class="truncate" :class="{ 'font-medium text-text-2': !isQuiet }">{{ name }}</span>
    </span>
</template>
