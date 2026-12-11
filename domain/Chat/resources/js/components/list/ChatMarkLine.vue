<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * A mark in the chat as the design draws it: one quiet line of an icon and what the agent is doing.
 */
defineProps<{ mark: ChatEntryData }>();
</script>

<template>
    <span class="inline-flex w-fit items-center gap-1.75 self-start text-badge text-text-3" data-chat-mark>
        <template v-if="mark.icon !== null">
            <Icon :name="mark.icon" :size="14" class="shrink-0" />
        </template>
        <span class="min-w-0">{{ mark.text }}</span>
    </span>
</template>
