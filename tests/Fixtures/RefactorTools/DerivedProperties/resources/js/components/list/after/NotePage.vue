<script setup lang="ts">
import { computed } from "vue";
import NoteText from "@components/list/NoteText.vue";

/**
 * A note and what it says.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    note: { text: string };
    tone: string;
}>();

// ----------[ Computed ]----------

const look = computed(() => `note-${props.tone}`);
</script>

<template>
    <NoteText :note="note" :look="look" />
</template>
