<script setup lang="ts">
import type { FramedButtonProps } from "@components/button/buttonProps";
import FramedButton from "@components/button/FramedButton.vue";

/**
 * A quiet action, such as Cancel, that shows its frame only under the pointer.
 */

// ----------[ Setup ]----------

defineProps<FramedButtonProps>();
</script>

<template>
    <FramedButton v-bind="$props" colors="border-transparent text-text-2 hover:bg-hover hover:text-text">
        <slot />
    </FramedButton>
</template>
