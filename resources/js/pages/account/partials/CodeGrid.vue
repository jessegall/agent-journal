<script setup lang="ts">
/** A short list of codes in two columns of monospaced text on a raised box, such as two-step sign-in's backup codes. */
defineProps<{ codes: string[]; label: string }>();
</script>

<template>
    <div
        :aria-label="label"
        role="list"
        class="grid grid-cols-2 gap-x-6 gap-y-1.5 rounded-field border border-line bg-bg-2 px-4 py-3.5 font-mono text-field text-text"
        data-code-grid
    >
        <template v-for="code in codes" :key="code">
            <span role="listitem">{{ code }}</span>
        </template>
    </div>
</template>
