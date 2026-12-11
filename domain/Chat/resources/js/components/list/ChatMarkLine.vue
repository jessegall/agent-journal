<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * A mark in the chat as the design draws it: one quiet line of an icon and what the agent is doing or did, which
 * opens the mark's dialog when clicked.
 */
defineProps<{ mark: ChatEntryData }>();
const emit = defineEmits<{ open: [] }>();
</script>

<template>
    <Button
        variant="bare"
        class="inline-flex w-fit items-center gap-1.75 self-start rounded-sm text-left text-badge text-text-3 hover:text-text-2 focus-visible:outline-2 focus-visible:outline-focus"
        data-chat-mark
        @click="emit('open')"
    >
        <template v-if="mark.icon !== null">
            <Icon :name="mark.icon" :size="14" class="shrink-0" />
        </template>
        <span class="min-w-0">{{ mark.text }}</span>
        <template v-if="mark.details.length > 0">
            <span
                class="max-w-72 min-w-0 self-center truncate text-[10px] leading-none text-text-4 opacity-80"
                data-chat-mark-detail
                >{{ mark.details[0].value }}</span
            >
        </template>
    </Button>
</template>
