<script setup lang="ts">
/**
 * A text the journal's safe Markdown renderer turned into HTML on the server, such as a report's or a revision's text.
 */
defineProps<{ html: string }>();
</script>

<template>
    <div class="prose max-w-none [overflow-wrap:anywhere]" v-html="html" />
</template>
