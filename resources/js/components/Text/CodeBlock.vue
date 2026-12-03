<script setup lang="ts">
defineProps<{ wrap?: boolean; framed?: boolean }>();
</script>

<template>
    <pre class="overflow-x-auto font-mono text-small" :class="{ 'whitespace-pre-wrap break-words': wrap, 'rounded-field border border-line bg-code-bg p-3': framed }"><code><slot /></code></pre>
</template>
