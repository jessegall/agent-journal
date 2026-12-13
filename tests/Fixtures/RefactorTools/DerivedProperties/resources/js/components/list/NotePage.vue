<script setup lang="ts">
import { computed } from "vue";
import NoteText from "@components/list/NoteText.vue";

/**
 * A note and what it says.
 */

// ----------[ Props ]----------

const props = defineProps<{ note: { text: string }; tone: string }>();

// ----------[ Computed ]----------

const isLong = computed(() => props.note.text.length > 80);
const look = computed(() => `note-${props.tone}`);
</script>

<template>
    <NoteText :note="note" :is-long="isLong" :look="look" />
</template>
