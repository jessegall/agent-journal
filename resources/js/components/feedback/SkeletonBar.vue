<script setup lang="ts">
defineProps<{ height: "normal" | "tall" | "argument" | "column" | "item" | "icon"; width?: string }>();
</script>
<template>
    <div
        aria-hidden="true"
        :style="{ width }"
        class="animate-pulse motion-reduce:animate-none"
        :class="
            {
                normal: 'h-5 rounded bg-hover',
                tall: 'h-6 rounded bg-hover',
                argument: 'h-[9px] rounded-[3px] bg-skel',
                column: 'h-2.5 rounded-[3px] bg-skel',
                item: 'h-2.5 rounded-[3px] skeleton-shimmer',
                icon: 'size-3.5 shrink-0 rounded-[3px] skeleton-shimmer',
            }[height]
        "
    />
</template>
