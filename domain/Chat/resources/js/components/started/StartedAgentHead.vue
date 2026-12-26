<script setup lang="ts">
import { computed } from "vue";
import type { WorkMessageEntryData } from "@generated/types/chat";
import TalkHead from "@domain/chat/components/talk/TalkHead.vue";

/**
 * The line above a box says who wrote to whom and when. Several children are named by how many they are.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: WorkMessageEntryData;
    several?: string;
}>();

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);
const agent = computed(() => ({ name: message.value.parent.name, author: message.value.parent }));
const child = computed(() => ({ name: props.several ?? message.value.name, isChild: true }));
</script>

<template>
    <template v-if="message.isByAssignee">
        <TalkHead :from="child" :to="agent" :at="entry.at" />
    </template>
    <template v-else>
        <TalkHead :from="agent" :to="child" :at="entry.at" />
    </template>
</template>
