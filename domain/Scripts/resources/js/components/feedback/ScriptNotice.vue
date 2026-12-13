<script setup lang="ts">
/**
 * A line above the script editor that says something about the script, with its buttons after it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div class="flex flex-none items-center gap-3 border-b border-line px-4 py-2 text-small text-text-2" role="status">
        <span class="min-w-0 flex-1">{{ text }}</span>
        <slot />
    </div>
</template>
