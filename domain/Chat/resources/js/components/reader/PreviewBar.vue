<script setup lang="ts">
/**
 * The bar under a preview with what it says and its controls, such as an image's size and its zoom, or a PDF's page
 * between the buttons that turn it, which stand `centred`.
 */

// ----------[ Setup ]----------

defineProps<{
    centred?: boolean;
}>();
</script>

<template>
    <footer
        class="flex flex-none items-center gap-2 border-t border-line px-4 py-2 text-small text-text-3"
        :class="{ 'justify-center': centred }"
        data-preview-bar
    >
        <slot />
    </footer>
</template>
