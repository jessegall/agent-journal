<script setup lang="ts">
import Input from "@components/form/Input.vue";

/**
 * A number input in the shared input look with its unit inside the box at the right end, so inputs of different units
 * keep one width and line up.
 */

// ----------[ Setup ]----------

defineProps<{
    unit: string;
    label: string;
    invalid?: boolean;
}>();

const value = defineModel<string>({ default: "" });
</script>

<template>
    <div
        class="input flex w-36 items-center gap-1.5 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus"
        :aria-invalid="invalid || undefined"
        data-unit-input
    >
        <Input
            v-model="value"
            bare
            :aria-label="label"
            :invalid="invalid"
            inputmode="numeric"
            class="w-full text-right"
        />
        <span class="flex-none text-small text-text-3" data-setting-unit>{{ unit }}</span>
    </div>
</template>
