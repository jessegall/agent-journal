<script setup lang="ts">
import type { FramedButtonProps } from "@components/button/buttonProps";
import FramedButton from "@components/button/FramedButton.vue";

/**
 * An action that cannot be undone, such as Delete.
 */

// ----------[ Setup ]----------

defineProps<FramedButtonProps>();
</script>

<template>
    <FramedButton v-bind="$props" colors="border-danger bg-danger text-on-danger hover:brightness-112">
        <slot />
    </FramedButton>
</template>
