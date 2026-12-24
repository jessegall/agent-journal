<script setup lang="ts">
/**
 * The numbers beside how a check stands, behind a line where there is room for one.
 */

// ----------[ Setup ]----------

defineSlots<{
    default: () => unknown;
}>();
</script>

<template>
    <span aria-hidden="true" class="mx-3 h-9 w-px bg-line max-sm:hidden" />
    <div class="flex flex-wrap gap-x-4 gap-y-4 max-sm:w-full sm:gap-x-9"><slot /></div>
</template>
