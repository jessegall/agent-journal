<script setup lang="ts">
import Toggle from "@components/form/Toggle.vue";

/**
 * A switch with its state in words before it. It turns once the server says so.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    word: string;
    isOn: boolean;
}>();

const emit = defineEmits<{
    turn: [];
}>();
</script>

<template>
    <span class="flex items-center gap-2 text-small text-text-2">
        <span aria-hidden="true" v-text="word" />
        <Toggle
            :label="label"
            :model-value="isOn"
            class="relative after:absolute after:-inset-3.5"
            @update:model-value="emit('turn')"
        />
    </span>
</template>
