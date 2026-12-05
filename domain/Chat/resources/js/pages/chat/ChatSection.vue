<script setup lang="ts">
import { useHostKey } from "@shared/hostKey";
import { loadMoreOfDock } from "../../chatReload";
import type { ChatData } from "@generated/types/chat";
import { computed } from "vue";
import ChatPane from "./ChatPane.vue";

const props = defineProps<ChatData>();
// A new object per answer, so the pane's watches hear every read.
const chat = computed(() => ({ ...props }));
const hostKey = useHostKey();
</script>

<template>
    <ChatPane :chat="chat" :load-more="loadMoreOfDock" :protected-prop="hostKey" />
</template>
