<script setup lang="ts">
/**
 * One line of a section on an integration's page: its name, what stands under it, and its value at the right end.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();
</script>

<template>
    <li class="flex items-center gap-3 border-t border-line px-6 py-2.5">
        <div class="min-w-0 flex-1">
            <p class="m-0 truncate text-body text-text">{{ name }}</p>
            <slot />
        </div>
        <slot name="end" />
    </li>
</template>
