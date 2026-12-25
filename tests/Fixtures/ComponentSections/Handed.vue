<script setup lang="ts">
import { computed } from "vue";
import { useWordCount } from "./useWordCount";

/**
 * The words that count.
 */
const props = defineProps<{ words: string[] }>();

const longWords = computed(() => props.words.filter((word) => word.length > 3));
const { count } = useWordCount({ words: () => longWords.value });
</script>

<template>
    <p>{{ count }}</p>
</template>
