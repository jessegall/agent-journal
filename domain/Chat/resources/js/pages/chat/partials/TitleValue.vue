<script setup lang="ts">
/**
 * The value that follows a title, such as the skill after Skill loaded: a centred dot, then the value in smaller,
 * muted text.
 */
defineProps<{ value: string }>();
</script>

<template>
    <span aria-hidden="true" class="mx-1.5 inline-block size-0.75 shrink-0 rounded-full bg-text-4 align-middle" />
    <span class="truncate text-badge font-normal text-text-3" data-title-value>{{ value }}</span>
</template>
