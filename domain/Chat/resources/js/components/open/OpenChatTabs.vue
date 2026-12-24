<script setup lang="ts">
import type { OpenChatData } from "@generated/types/chat";
import OpenChatTab from "./OpenChatTab.vue";

/**
 * The minimised chats side by side at the bottom of the screen, at the right; on a phone they fill its width.
 */

// ----------[ Setup ]----------

defineProps<{
    chatKeys: string[];
    chats: Record<string, OpenChatData | null>;
    right: number;
}>();

const emit = defineEmits<{
    open: [key: string];
    close: [key: string];
}>();
</script>

<template>
    <div
        class="fixed right-(--tabs-right) bottom-0 z-(--z-window) flex items-end gap-2 max-[760px]:inset-x-2 max-[760px]:bottom-2"
        :style="{ '--tabs-right': `${right}px` }"
        data-open-chat-tabs
    >
        <template v-for="key in chatKeys" :key="key">
            <OpenChatTab :chat="chats[key] ?? null" @open="emit('open', key)" @close="emit('close', key)" />
        </template>
    </div>
</template>
