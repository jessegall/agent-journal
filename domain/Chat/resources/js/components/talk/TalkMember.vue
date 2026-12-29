<script setup lang="ts">
import ChatAvatar from "../display/ChatAvatar.vue";
import StartedAgentMark from "@domain/chat/components/started/StartedAgentMark.vue";
import type { TalkMemberProps } from "./talkMembers";

/**
 * One who writes or reads in a talk between agents: the mark and the name, or the marks of the first few of several.
 */

// ----------[ Setup ]----------

defineProps<TalkMemberProps & { isQuiet?: boolean }>();
</script>

<template>
    <span class="flex min-w-0 items-center gap-1.5">
        <template v-if="isChild"><StartedAgentMark /></template>
        <template v-else-if="author"><ChatAvatar :author="author" /></template>
        <template v-else-if="authors">
            <span class="flex flex-none gap-0.5" data-talk-marks>
                <template v-for="(one, index) in authors" :key="index"><ChatAvatar :author="one" /></template>
            </span>
        </template>
        <span class="truncate" :class="{ 'font-medium text-text-2': !isQuiet }">{{ name }}</span>
    </span>
</template>
