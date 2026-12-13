<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import type { ButtonProps } from "@components/button/buttonProps";

/**
 * A choice drawn as a card that fills its width and lays out what it holds.
 */

// ----------[ Setup ]----------

defineProps<ButtonProps>();
</script>

<template>
    <BaseButton
        v-bind="$props"
        class="flex w-full cursor-pointer items-center gap-2.5 rounded-field border border-border-2 px-2.5 py-1.5 text-left text-text hover:border-border-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-45"
    >
        <slot />
    </BaseButton>
</template>
