<script setup lang="ts">
/**
 * The icon of a service as its own site shows it, on a light ground so a dark one stays visible too.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        address: string;
        size?: number;
    }>(),
    {
        size: 16,
    },
);
</script>

<template>
    <span
        class="grid flex-none place-items-center overflow-hidden rounded-sm bg-white"
        :style="{ width: `${size}px`, height: `${size}px` }"
        data-site-icon
    >
        <img class="size-full object-contain" :src="address" alt="" />
    </span>
</template>
