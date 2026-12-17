<script setup lang="ts">
import type { FramedButtonProps } from "@components/button/buttonProps";
import FramedButton from "@components/button/FramedButton.vue";

/**
 * A quiet action in the header of a terminal window, light on its dark background.
 */

// ----------[ Setup ]----------

defineProps<FramedButtonProps>();
</script>

<template>
    <FramedButton v-bind="$props" colors="border-transparent text-term-dim hover:bg-white/10 hover:text-term-text">
        <slot />
    </FramedButton>
</template>
