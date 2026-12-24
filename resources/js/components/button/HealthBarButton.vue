<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * A button on the red bar, where the common buttons cannot be read: plain, or white for the one that shows what is wrong.
 */

// ----------[ Setup ]----------

defineProps<{
    href?: string;
    pending?: boolean;
    primary?: boolean;
}>();
</script>

<template>
    <BaseButton
        :href="href"
        :pending="pending"
        class="relative inline-flex h-7 flex-none items-center justify-center gap-1.25 rounded-control px-2.5 text-small whitespace-nowrap transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-on-danger max-[760px]:h-11"
        :class="
            primary
                ? 'min-w-16 bg-on-danger font-semibold text-danger-fill hover:bg-on-danger/90'
                : 'text-on-danger hover:bg-black/18 aria-expanded:bg-black/18'
        "
    >
        <slot />
    </BaseButton>
</template>
