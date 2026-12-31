<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * A switch beside the search field that narrows how text is matched.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

const isOn = defineModel<boolean>({ required: true });
</script>

<template>
    <BaseButton
        class="h-7 flex-none cursor-pointer rounded-control text-small"
        :class="isOn ? 'bg-sel text-text' : 'text-text-3 hover:text-text'"
        :aria-label="label"
        :aria-pressed="isOn"
        :title="label"
        @click="isOn = !isOn"
    >
        <slot />
    </BaseButton>
</template>
