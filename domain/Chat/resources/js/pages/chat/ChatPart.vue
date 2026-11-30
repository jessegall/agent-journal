<script setup lang="ts">
import { useHostProp } from "@library/hostProp";
import { useWindowReload } from "@library/useWindowQuery";
import type { ChatData } from "@generated/types/chat";
import { computed } from "vue";
import ChatPane from "./partials/ChatPane.vue";
import TerminalModal from "./partials/TerminalModal.vue";

const props = defineProps<ChatData>();
// A new object per answer, so the pane's watches hear every read.
const chat = computed(() => ({ ...props }));
const hostProp = useHostProp();
const reload = useWindowReload();

function loadMore(token: string): void {
  reload({ dock: token });
}
</script>

<template>
  <ChatPane :chat="chat" :load-more="loadMore" :protected-prop="hostProp" />
  <TerminalModal :agents="chat.agents" />
</template>
