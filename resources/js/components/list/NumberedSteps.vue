<script setup lang="ts">
/**
 * Steps read in order: each line after its number in a small grey circle.
 */
defineProps<{ steps: readonly string[] }>();
</script>

<template>
    <ol class="m-0 flex list-none flex-col gap-2.5 p-0" data-numbered-steps>
        <template v-for="(step, index) in steps" :key="index">
            <li class="flex gap-2.5 text-field text-text-2">
                <span
                    class="flex size-5 flex-none items-center justify-center rounded-full bg-chip text-meta font-semibold text-text-2"
                    >{{ index + 1 }}</span
                >
                <span>{{ step }}</span>
            </li>
        </template>
    </ol>
</template>
