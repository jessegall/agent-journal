<script setup lang="ts">
/** The filled label of what the viewer did not open yet, such as a pin. */
</script>

<template>
    <span
        class="inline-flex h-5 flex-none items-center rounded-full bg-brand px-2 text-badge font-medium whitespace-nowrap text-on-brand"
        data-new-label
    >
        <slot />
    </span>
</template>
