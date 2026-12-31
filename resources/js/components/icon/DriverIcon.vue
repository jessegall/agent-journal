<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { DriverMarkData } from "@generated/types/core";

/**
 * A driver's own product mark, as the driver declares it on the server: a mark in its own colours is drawn as an image,
 * so it keeps them in light and dark, and a mark in the text colour as a mask, so it follows light and dark. Without a
 * mark it draws the neutral users icon.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        mark: DriverMarkData | null;
        size?: 12 | 14 | 16 | 18;
        isMonochrome?: boolean;
    }>(),
    {
        size: 16,
    },
);
</script>

<template>
    <template v-if="mark && mark.hasBrandColours && !isMonochrome">
        <img :src="mark.markUrl" :width="size" :height="size" alt="" aria-hidden="true" class="block flex-none" />
    </template>
    <template v-else-if="mark">
        <span
            aria-hidden="true"
            class="block flex-none bg-current"
            :style="{
                width: `${size}px`,
                height: `${size}px`,
                maskImage: `url(${mark.markUrl})`,
                maskSize: 'contain',
                maskRepeat: 'no-repeat',
                maskPosition: 'center',
            }"
        />
    </template>
    <template v-else>
        <Icon name="users" :size="size" class="text-text-3" />
    </template>
</template>
