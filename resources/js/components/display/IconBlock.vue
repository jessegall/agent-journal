<script setup lang="ts">
/**
 * A block with an icon before it and an optional part at its end, such as a button, all lined up at the top.
 */
</script>

<template>
    <div class="flex items-start gap-2.5" data-icon-block>
        <span class="mt-px flex-none"><slot name="icon" /></span>
        <div class="flex min-w-0 flex-1 flex-col gap-0.5"><slot /></div>
        <slot name="end" />
    </div>
</template>
