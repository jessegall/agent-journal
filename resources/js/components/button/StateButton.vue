<script setup lang="ts">
import type { FramedButtonProps } from "@components/button/buttonProps";
import SecondaryButton from "@components/button/SecondaryButton.vue";

/**
 * A way on from a page with nothing to read, large enough for a finger on a phone.
 */

// ----------[ Setup ]----------

defineProps<FramedButtonProps>();
</script>

<template>
    <SecondaryButton v-bind="$props" class="max-[760px]:h-11 max-[760px]:px-4.5 max-[760px]:text-[14px]">
        <slot />
    </SecondaryButton>
</template>
