<script setup lang="ts">
import type { FramedButtonProps } from "@components/button/buttonProps";
import FramedButton from "@components/button/FramedButton.vue";

/**
 * An action that cannot be undone among other content, such as Delete at the end of a page: red words in a red line. The red
 * filled one stands in the dialog it opens.
 */

// ----------[ Setup ]----------

defineProps<FramedButtonProps>();
</script>

<template>
    <FramedButton v-bind="$props" colors="border-danger-line bg-bg text-danger hover:bg-danger-soft">
        <slot />
    </FramedButton>
</template>
