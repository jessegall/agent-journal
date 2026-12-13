<script setup lang="ts">
import QuietLine from "@components/list/QuietLine.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * A mark in the chat as the design draws it: one quiet line of an icon and what the agent is doing or did, which
 * opens the mark's dialog when clicked.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: ChatEntryData;
}>();

const emit = defineEmits<{
    open: [];
}>();
</script>

<template>
    <QuietLine :icon="mark.icon" :text="mark.text" data-chat-mark @click="emit('open')">
        <template v-if="mark.details.length > 0">
            <span
                class="max-w-72 min-w-0 self-center truncate text-[10px] leading-4 text-text-4 opacity-80"
                data-chat-mark-detail
            >
                {{ mark.details[0].value }}
            </span>
        </template>
    </QuietLine>
</template>
