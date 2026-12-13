<script setup lang="ts">
import { computed, ref } from "vue";

/**
 * The search of the notes.
 */
const props = defineProps<{ query: string | null }>();

const startWords = computed(() => props.query ?? "");
const words = ref(startWords.value);
</script>

<template>
    <input v-model="words" />
</template>
