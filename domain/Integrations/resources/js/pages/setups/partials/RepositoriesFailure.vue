<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoteBox from "@components/feedback/NoteBox.vue";

/**
 * Why the repositories could not be read, with a button that reads them again.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    tryAgainLabel: string;
}>();

const emit = defineEmits<{
    retry: [];
}>();
</script>

<template>
    <div class="flex flex-col gap-2">
        <NoteBox tone="danger" role="alert">{{ text }}</NoteBox>
        <SecondaryButton size="small" class="self-start" @click="emit('retry')">{{ tryAgainLabel }}</SecondaryButton>
    </div>
</template>
