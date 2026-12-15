<script setup lang="ts">
/**
 * One piece of text in a framed list item: its name with a few notes beside it, such as where it comes from and its
 * size, above the text, which scrolls when long.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    notes: readonly string[];
    text: string;
    isMono?: boolean;
}>();
</script>

<template>
    <li class="rounded-field border border-line" data-text-piece>
        <p class="flex items-center gap-3 border-b border-line px-3 py-2 text-small">
            <span class="flex-1 text-text" :class="{ 'font-mono': isMono }" v-text="label" />
            <template v-for="(note, index) in notes" :key="index">
                <span class="text-text-3">{{ note }}</span>
            </template>
        </p>
        <pre class="max-h-64 overflow-auto px-3 py-2 text-small whitespace-pre-wrap text-text-2" v-text="text" />
    </li>
</template>
