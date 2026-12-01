<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import type { TerminalPage } from "@library/CoreTypes";
import AgentTerminalPart from "./AgentTerminalPart.vue";

/**
 * An agent's terminal, the whole page.
 */
defineProps<{ terminal: TerminalPage["terminal"]; chatUrl: TerminalPage["chatUrl"] }>();

setLayoutProps({ title: "Terminal" });
</script>

<template>
    <div class="h-full"><AgentTerminalPart v-bind="terminal" :chat-url="chatUrl" /></div>
</template>
