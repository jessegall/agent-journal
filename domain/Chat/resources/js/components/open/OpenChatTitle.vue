<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import { computed } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import type { OpenChatData } from "@generated/types/chat";

/**
 * The name of an open chat in the bar of its window, with the mark of its agent; empty until the chat is read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chat: OpenChatData | null;
    isInFront: boolean;
}>();

// ----------[ Computed ]----------

const agent = computed(() => props.chat?.agent);
</script>

<template>
    <span class="flex min-w-0 flex-1 items-center gap-1.5 pointer-coarse:gap-2">
        <template v-if="agent"><DriverMark :mark="agent.mark" :size="12" :state="agent.status" /></template>
        <span
            class="truncate text-small font-medium max-[760px]:text-card"
            :class="isInFront ? 'text-text' : 'text-text-2'"
            data-open-chat-name
        >
            <NamingName :is-naming="Boolean(chat?.isNaming)" :name="chat?.label" />
        </span>
    </span>
</template>
