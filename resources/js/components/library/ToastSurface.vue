<script setup lang="ts">
defineProps<{ tone?: "normal" | "failure" }>();
</script>
<template>
    <div class="flex items-center gap-2.5 rounded-menu border bg-raised px-3 py-[9px] text-small text-text-2 shadow-pop"
         :class="tone === 'failure' ? 'border-danger' : 'border-border-2'">
        <slot name="leading" />
        <div class="min-w-0 flex-1"><slot name="message"><slot /></slot></div>
        <slot name="actions" />
    </div>
</template>
