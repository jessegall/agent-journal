<script setup lang="ts">
import Mark from "@components/feedback/Mark.vue";
import GoodMark from "@components/feedback/GoodMark.vue";
import QuietMark from "@components/feedback/QuietMark.vue";

/**
 * Three marks beside each other.
 */
defineProps<{ tone: string }>();
</script>

<template>
    <GoodMark class="ml-1">Ready</GoodMark>
    <QuietMark label="Waiting" />
    <Mark :tone="tone" />
</template>
