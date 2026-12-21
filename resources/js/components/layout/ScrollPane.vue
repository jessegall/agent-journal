<script setup lang="ts">
/**
 * What stands under a header and takes the height that is left: it scrolls, or its content does when it `fills` it.
 */

// ----------[ Setup ]----------

defineProps<{
    fills?: boolean;
}>();
</script>

<template>
    <div
        class="flex min-h-0 flex-1 flex-col"
        :class="fills ? 'overflow-hidden' : 'overflow-x-hidden overflow-y-auto'"
        scroll-region
        data-reader-scroll
    >
        <slot />
    </div>
</template>
