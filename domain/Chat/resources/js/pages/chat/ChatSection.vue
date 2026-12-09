<script setup lang="ts">
import { useHostKey } from "@shared/hostKey";
import type { ChatData, TurnThinkingData } from "@generated/types/chat";
import { computed } from "vue";
import ChatPane from "./ChatPane.vue";

const props = defineProps<ChatData & { thinking?: TurnThinkingData[] }>();
// A new object per answer, so the pane's watches hear every read.
const chat = computed(() => ({ ...props }));
const hostKey = useHostKey();
</script>

<template>
    <ChatPane :chat="chat" :thinking="thinking" :protected-prop="hostKey" />
</template>
