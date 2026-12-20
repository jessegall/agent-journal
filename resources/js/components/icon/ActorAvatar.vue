<script setup lang="ts">
import { initialsOf } from "@shared/initials";

/**
 * The first letters of a user or an agent, in a small circle.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();
</script>

<template>
    <span
        aria-hidden="true"
        class="grid size-4.5 flex-none place-items-center rounded-full bg-chip text-[9px] font-semibold text-text-2"
    >
        {{ initialsOf(name) }}
    </span>
</template>
