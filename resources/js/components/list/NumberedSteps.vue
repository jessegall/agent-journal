<script setup lang="ts">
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
            <li class="flex items-baseline gap-2.5 text-(length:--text-card) text-text-2">
                <span
                    class="flex size-5 flex-none items-center justify-center rounded-full bg-chip text-small text-text"
                >
                    {{ index + 1 }}
                </span>
                <span>{{ step }}</span>
            </li>
        </template>
    </ol>
</template>
