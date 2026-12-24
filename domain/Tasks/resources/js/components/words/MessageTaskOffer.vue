<script setup lang="ts">
import type { MessageTaskOfferData } from "@generated/types/tasks";
import TaskOfWords from "./TaskOfWords.vue";

/**
 * Task beside the words someone chose in a message. Words typed in the message field offer nothing.
 */

// ----------[ Setup ]----------

defineProps<{
    offer: MessageTaskOfferData;
    words: string;
    message: { id: string } | null;
}>();

const emit = defineEmits<{
    taken: [];
}>();
</script>

<template>
    <template v-if="message">
        <TaskOfWords :dialog="offer.dialog" :words="words" :record="`message:${message.id}`" @taken="emit('taken')" />
    </template>
</template>
