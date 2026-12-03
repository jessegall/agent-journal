<script setup lang="ts">
defineProps<{ compact?: boolean; fixedTerms?: boolean; headers?: boolean }>();
</script>
<template>
    <dl :class="headers ? 'divide-y divide-line rounded-lg border border-line font-mono text-badge'
        : ['grid gap-y-1', fixedTerms ? 'grid-cols-[120px_minmax(0,1fr)]' : 'grid-cols-[auto_minmax(0,1fr)]',
           compact ? 'gap-x-3 text-small' : 'gap-x-4 text-field']"><slot /></dl>
</template>
