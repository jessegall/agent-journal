<script setup lang="ts">
/**
 * The last line of a dialog: the way out and the one action at the right, anything else at the left.
 */
</script>

<template>
    <footer class="flex shrink-0 items-center justify-end gap-2 pt-2.5 pr-3 pb-3 pl-4 max-[759px]:flex-wrap">
        <template v-if="$slots.secondary">
            <slot name="secondary" />
            <span class="flex-1 max-[759px]:hidden" />
        </template>
        <slot />
    </footer>
</template>
