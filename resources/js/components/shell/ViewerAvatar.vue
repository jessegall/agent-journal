<script setup lang="ts">
defineProps<{ initials: string; large?: boolean }>();
</script>

<template>
    <span
        aria-hidden="true"
        class="grid shrink-0 place-items-center rounded-full bg-chip text-meta font-medium text-text"
        :class="large ? 'size-8' : 'size-7'"
    >
        {{ initials }}
    </span>
</template>
