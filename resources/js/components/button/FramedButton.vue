<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import type { FramedButtonProps } from "@components/button/buttonProps";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A button with words in a frame, in the colours it is given. A pending one keeps its width, or shows its pending label,
 * and a disabled one takes no pointer, so its reason goes on a Tooltip around it.
 */

// ----------[ Setup ]----------

withDefaults(defineProps<FramedButtonProps & { colors: string }>(), {
    type: undefined,
    href: undefined,
    size: "normal",
});

const SIZE_CLASSES = {
    small: "h-6 rounded-button px-[9px] text-small",
    touch: "h-6 rounded-button px-[9px] text-small pointer-coarse:h-9 pointer-coarse:px-3 pointer-coarse:after:absolute pointer-coarse:after:-inset-y-1.25 pointer-coarse:after:inset-x-0",
    normal: "framed-button",
    large: "h-9 rounded-button px-3 text-field",
} as const;
</script>

<template>
    <BaseButton
        :type="type"
        :href="href"
        :pending="pending"
        :pending-label="pendingLabel"
        :disabled="disabled"
        :download="download"
        class="relative inline-flex items-center justify-center border whitespace-nowrap transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus disabled:pointer-events-none disabled:opacity-45"
        :class="[colors, SIZE_CLASSES[size], { 'w-full': isWide }]"
    >
        <template #default="{ isBusy }">
            <template v-if="isBusy && pendingLabel">
                <span class="inline-flex max-w-full min-w-0 items-center gap-1.5">
                    <Spinner />
                    {{ pendingLabel }}
                </span>
            </template>
            <template v-else>
                <span class="inline-flex max-w-full min-w-0 items-center gap-1.5" :class="{ invisible: isBusy }">
                    <slot />
                </span>
            </template>
        </template>
    </BaseButton>
</template>
