<script setup lang="ts">
import { useHostProp } from "@library/hostProp";
import { loadMoreOfDock } from "../../chatReload";
import type { ChatData } from "@generated/types/chat";
import { computed } from "vue";
import ChatPane from "./partials/ChatPane.vue";

const props = defineProps<ChatData>();
// A new object per answer, so the pane's watches hear every read.
const chat = computed(() => ({ ...props }));
const hostProp = useHostProp();
</script>

<template>
    <ChatPane :chat="chat" :load-more="loadMoreOfDock" :protected-prop="hostProp" />
</template>
