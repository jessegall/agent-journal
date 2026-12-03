<script setup lang="ts">
defineProps<{ height: "normal" | "tall" | "argument" | "column"; width?: string }>();
</script>
<template>
    <div aria-hidden="true" :style="{ width }" class="animate-pulse motion-reduce:animate-none"
         :class="{ normal: 'h-5 rounded bg-hover', tall: 'h-6 rounded bg-hover', argument: 'h-[9px] rounded-[3px] bg-skel', column: 'h-2.5 rounded-[3px] bg-skel' }[height]" />
</template>
