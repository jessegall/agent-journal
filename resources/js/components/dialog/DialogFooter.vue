<script setup lang="ts">
/**
 * The bar under a dialog: the way out and the one action at the right, anything else at the left. On a phone its buttons
 * share the width.
 */
</script>

<template>
    <footer
        class="flex min-h-12 shrink-0 items-center justify-end gap-2 border-t border-line py-2 pr-3 pl-4 max-[759px]:[&>a]:flex-1 max-[759px]:[&>button]:flex-1"
    >
        <template v-if="$slots.secondary">
            <slot name="secondary" />
            <span class="flex-1 max-[759px]:hidden" />
        </template>
        <slot />
    </footer>
</template>
