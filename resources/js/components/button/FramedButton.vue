<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import type { FramedButtonProps } from "@components/button/buttonProps";

/**
 * A button with words in a frame, in the colours it is given. A pending one keeps its width, and a disabled one takes no
 * pointer, so its reason goes on a Tooltip around it.
 */

// ----------[ Setup ]----------

withDefaults(defineProps<FramedButtonProps & { colors: string }>(), {
    type: undefined,
    href: undefined,
    size: "normal",
});
</script>

<template>
    <BaseButton
        :type="type"
        :href="href"
        :pending="pending"
        :disabled="disabled"
        :download="download"
        class="relative inline-flex items-center rounded-button border whitespace-nowrap transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus disabled:pointer-events-none disabled:opacity-45"
        :class="[colors, size === 'small' ? 'h-6 px-[9px] text-small' : 'h-7 px-[11px] text-field']"
    >
        <template #default="{ isBusy }">
            <span class="inline-flex items-center gap-1.5" :class="{ invisible: isBusy }"><slot /></span>
        </template>
    </BaseButton>
</template>
