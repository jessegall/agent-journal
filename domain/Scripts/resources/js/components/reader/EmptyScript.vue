<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";

/**
 * What an empty script shows: a way to start from an example.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    writeExample: [];
}>();
</script>

<template>
    <div
        class="pointer-events-none absolute inset-x-0 top-10 bottom-7 flex flex-col items-center justify-center p-6 text-center"
        data-script-empty
    >
        <p class="text-empty font-medium text-text-2">No script yet</p>
        <p class="mt-1 mb-3.5 max-w-105 text-field text-text-3">
            A script reacts to what an agent does. It starts with ON and the moment, such as ON StopRequested, and ends
            with END.
        </p>
        <SecondaryButton class="pointer-events-auto" data-script-example @click="emit('writeExample')">
            Start from an example
        </SecondaryButton>
    </div>
</template>
