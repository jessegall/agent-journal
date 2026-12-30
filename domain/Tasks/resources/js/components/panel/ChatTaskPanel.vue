<script setup lang="ts">
import TaskReader from "../reader/TaskReader.vue";
import type { ChatTaskPage } from "@generated/types/tasks";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * The panel beside a chat that reads one task of it, with its log.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<ChatTaskPage, "record" | "messages" | "timeline">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <TaskReader :reader="record" v-bind="partsOf(props)" :messages="messages" :timeline="timeline" />
</template>
