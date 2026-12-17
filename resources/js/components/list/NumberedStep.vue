<script setup lang="ts">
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
            <div class="flex flex-col gap-0.5">
                <span class="text-text">{{ title }}</span>
                <template v-if="line">
                    <span class="text-small text-text-3">{{ line }}</span>
                </template>
            </div>
            <slot />
        </div>
    </li>
</template>
