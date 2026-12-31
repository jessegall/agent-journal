<script setup lang="ts">
import { computed } from "vue";

/**
 * The icon of a service as its own site shows it, on a light ground so a dark one stays visible too. The ground ends a
 * pixel before the edge, or it shines through at the corners of a picture that fills its square.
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
        class="relative grid flex-none place-items-center overflow-hidden rounded-sm before:absolute before:inset-px before:rounded-[inherit] before:bg-white before:content-['']"
        :style="{ width: side, height: side }"
        data-site-icon
    >
        <img class="relative size-full scale-105 object-contain" :src="address" alt="" />
    </span>
</template>
