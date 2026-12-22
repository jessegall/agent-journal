<script setup lang="ts">
/** Initials in a circular avatar. */

// ----------[ Setup ]----------

defineProps<{
    initials: string;
}>();
</script>

<template>
    <span aria-hidden="true" class="grid flex-none place-items-center rounded-full">{{ initials }}</span>
</template>
