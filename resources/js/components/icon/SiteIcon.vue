<script setup lang="ts">
import { computed } from "vue";

/**
 * The icon of a service as its own site shows it, on a light ground so a dark one stays visible too.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        address: string;
        /** In pixels, or a length such as var(--icon-lg). */
        size?: number | string;
    }>(),
    {
        size: 16,
    },
);

// ----------[ Computed ]----------

const side = computed(() => (typeof props.size === "number" ? `${props.size}px` : props.size));
</script>

<template>
    <span
        class="grid flex-none place-items-center overflow-hidden rounded-sm bg-white"
        :style="{ width: side, height: side }"
        data-site-icon
    >
        <img class="size-full object-contain" :src="address" alt="" />
    </span>
</template>
