<script setup lang="ts">
import TitledLine from "@components/text/TitledLine.vue";

/**
 * One step in the order it happens: its number, its line and what it holds below, such as a button or a field.
 */

// ----------[ Setup ]----------

defineProps<{
    number: number;
    title: string;
    line?: string;
}>();
</script>

<template>
    <li class="flex gap-2.5 text-(length:--text-card) text-text-2" data-numbered-step>
        <span class="flex size-5 flex-none items-center justify-center rounded-full bg-chip text-small text-text">
            {{ number }}
        </span>
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <TitledLine :title="title" :line="line" class="text-text" />
            <slot />
        </div>
    </li>
</template>
