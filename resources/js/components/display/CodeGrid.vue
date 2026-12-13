<script setup lang="ts">
/**
 * Codes to keep, two to a row in a fixed-width font, such as two-step sign-in's backup codes.
 */

// ----------[ Setup ]----------

defineProps<{
    codes: string[];
}>();
</script>

<template>
    <ul
        class="m-0 grid w-full list-none grid-cols-2 gap-x-6 gap-y-2 rounded-card border border-border bg-surface p-4 font-mono text-field"
        data-code-grid
    >
        <template v-for="code in codes" :key="code">
            <li data-code>{{ code }}</li>
        </template>
    </ul>
</template>
