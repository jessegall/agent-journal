<script setup lang="ts">
import RecordCard from "../components/display/RecordCard.vue";
import type { RecordCardData } from "@generated/types/chat";

/**
 * The card of a record on a page outside a chat: its facts, its actions and the part its domain draws, to decide on in
 * place. `changed` says that the part changed the record.
 */

// ----------[ Setup ]----------

defineProps<{
    card: RecordCardData;
}>();

defineEmits<{
    changed: [];
}>();
</script>

<template>
    <RecordCard class="min-h-fit" :card="card" @changed="$emit('changed')" />
</template>
