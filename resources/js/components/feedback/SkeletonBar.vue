<script setup lang="ts">
defineProps<{ height: "normal" | "tall" | "argument" | "column" | "item" | "icon"; width?: string }>();
</script>
<template>
    <span
        aria-hidden="true"
        :style="{ width }"
        class="skeleton-shimmer block motion-reduce:animate-none"
        :class="
            {
                normal: 'h-5 rounded',
                tall: 'h-6 rounded',
                argument: 'h-[9px] rounded-[3px]',
                column: 'h-2.5 rounded-[3px]',
                item: 'h-2.5 rounded-[3px]',
                icon: 'size-3.5 shrink-0 rounded-[3px]',
            }[height]
        "
    />
</template>
