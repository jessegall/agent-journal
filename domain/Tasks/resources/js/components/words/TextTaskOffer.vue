<script setup lang="ts">
import type { TextTaskOfferData } from "@generated/types/tasks";
import TaskOfWords from "./TaskOfWords.vue";

/**
 * Task for the words someone chose in the text of a record, under them or as an icon in the toolbar over them.
 */

// ----------[ Setup ]----------

defineProps<{
    offer: TextTaskOfferData;
    words: string;
    isIcon?: boolean;
}>();

const emit = defineEmits<{
    taken: [];
}>();
</script>

<template>
    <TaskOfWords
        :dialog="offer.dialog"
        :words="words"
        :record="offer.record"
        :is-icon="isIcon"
        @taken="emit('taken')"
    />
</template>
