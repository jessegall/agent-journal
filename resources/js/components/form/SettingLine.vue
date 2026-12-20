<script setup lang="ts">
/**
 * A label with one small control or value at its end, the same in a menu and in a panel.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();
</script>

<template>
    <div class="flex min-h-8.5 items-center gap-2 px-2 py-1 text-field" data-setting-line>
        <span class="min-w-0 flex-1 truncate text-text-2">{{ label }}</span>
        <slot />
    </div>
</template>
