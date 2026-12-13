<script setup lang="ts">
import type { FramedButtonProps } from "@components/button/buttonProps";
import FramedButton from "@components/button/FramedButton.vue";

/**
 * The action a page or a dialog is about.
 */

// ----------[ Setup ]----------

defineProps<FramedButtonProps>();
</script>

<template>
    <FramedButton v-bind="$props" colors="border-brand bg-brand text-on-brand hover:brightness-112">
        <slot />
    </FramedButton>
</template>
