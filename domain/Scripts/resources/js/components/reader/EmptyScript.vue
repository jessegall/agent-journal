<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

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
        <p class="text-empty font-medium text-text-2">{{ translate("scripts.frontend.reader.empty.no_script_yet") }}</p>
        <p class="mt-1 mb-3.5 max-w-105 text-field text-text-3">
            {{ translate("scripts.frontend.reader.empty.a_script_reacts_to") }}
        </p>
        <SecondaryButton class="pointer-events-auto" data-script-example @click="emit('writeExample')">
            {{ translate("scripts.frontend.reader.empty.start_from_an_example") }}
        </SecondaryButton>
    </div>
</template>
