<script setup lang="ts">
import TaskReader from "../reader/TaskReader.vue";
import type { ChatTaskPage } from "@generated/types/tasks";

/**
 * The panel beside a chat that reads one task of it, with its log.
 */

// ----------[ Setup ]----------

defineProps<Pick<ChatTaskPage, "record" | "messages" | "timeline">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <TaskReader :reader="record" :messages="messages" :timeline="timeline" />
</template>
