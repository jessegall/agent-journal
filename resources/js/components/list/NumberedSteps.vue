<script setup lang="ts">
import NumberedStep from "@components/list/NumberedStep.vue";

/**
 * Short lines in the order they happen, each after its number.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: string[];
}>();
</script>

<template>
    <ol class="m-0 flex list-none flex-col gap-2 p-0" data-numbered-steps>
        <template v-for="(step, index) in steps" :key="step">
            <NumberedStep :number="index + 1" :title="step" />
        </template>
    </ol>
</template>
