<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import SwitchMark from "@components/form/SwitchMark.vue";

/**
 * A line that turns something on or off wherever it is pressed: its label with a switch at its end.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    disabled?: boolean;
}>();

const isOn = defineModel<boolean>({ required: true });
</script>

<template>
    <BaseButton
        role="switch"
        :aria-checked="isOn"
        :disabled="disabled"
        class="disabled:pointer-events-none disabled:opacity-45 flex min-h-8.5 w-full items-center gap-2 rounded-control px-2 py-1 text-left text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-11"
        data-switch-line
        @click="isOn = !isOn"
    >
        <span class="min-w-0 flex-1 truncate">{{ label }}</span>
        <SwitchMark :checked="isOn" />
    </BaseButton>
</template>
