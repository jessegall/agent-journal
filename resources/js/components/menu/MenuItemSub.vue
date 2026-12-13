<script setup lang="ts">
import TruncatedText from "@components/Text/TruncatedText.vue";

/**
 * The second line of a MenuItem: one line of --text-badge text in --text-3 under its label, ending in an ellipsis.
 * It has no role of its own: a screen reader reads it as part of the item.
 */
</script>

<template>
    <TruncatedText class="text-badge text-text-3"><slot /></TruncatedText>
</template>
