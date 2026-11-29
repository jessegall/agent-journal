<script setup lang="ts">
import type { ChatWindowData } from "@generated/types/chat";
import ChatPart from "./ChatPart.vue";

const chat = defineProps<ChatWindowData>();
</script>

<template>
  <ChatPart v-bind="chat" />
</template>
