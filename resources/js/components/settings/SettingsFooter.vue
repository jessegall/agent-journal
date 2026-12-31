<script setup lang="ts">
/**
 * The bar at the bottom of a settings page that stays in sight while something waits for a press, such as a choice that is
 * not applied yet: at the left what the press does, at the right its buttons.
 */
</script>

<template>
    <footer class="sticky bottom-0 z-2 order-last mt-auto border-t border-line bg-bg-2 px-settings">
        <div class="flex min-h-13 flex-wrap items-center gap-2 py-2 text-small text-text-2">
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-4.5 gap-y-0.5"><slot /></div>
            <div class="ml-auto flex flex-none items-center gap-2"><slot name="actions" /></div>
        </div>
    </footer>
</template>
