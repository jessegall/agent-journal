<script setup lang="ts">
import { computed } from "vue";
import type { SubagentMessageEntryData } from "@generated/types/chat";
import TalkHead from "../talk/TalkHead.vue";

/**
 * The line above a box says who wrote to whom and when. Several subagents are named by how many they are.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: SubagentMessageEntryData;
    several?: string;
}>();

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);
const agent = computed(() => ({ name: message.value.parent.name, author: message.value.parent }));
const subagent = computed(() => ({ name: props.several ?? message.value.name, isSubagent: true }));
</script>

<template>
    <template v-if="message.isBySubagent">
        <TalkHead :from="subagent" :to="agent" :at="entry.at" />
    </template>
    <template v-else>
        <TalkHead :from="agent" :to="subagent" :at="entry.at" />
    </template>
</template>
