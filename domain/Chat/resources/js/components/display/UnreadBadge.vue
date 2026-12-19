<script setup lang="ts">
/**
 * How many messages of a chat you have not read, in a red badge; nothing when you have read them all.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
}>();
</script>

<template>
    <template v-if="count > 0">
        <span
            class="inline-grid min-h-3.5 min-w-3.5 place-items-center rounded-full bg-danger px-[3px] text-[10px] leading-none font-semibold text-on-danger tabular-nums"
            data-unread-badge
        >
            {{ count }}
        </span>
    </template>
</template>
