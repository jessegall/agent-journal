<script setup lang="ts">
/**
 * Initials in a circular avatar, sized by the circle's own width so they keep room around them at every size. Its
 * caller sets the circle's size and colours, never the size of the letters.
 */

// ----------[ Setup ]----------

defineProps<{
    initials: string;
}>();

const LETTERS = "42cqw";
</script>

<template>
    <span aria-hidden="true" class="@container grid flex-none place-items-center rounded-full">
        <span class="leading-none tracking-[-0.03em]" :style="{ fontSize: LETTERS }" data-initials>
            {{ initials }}
        </span>
    </span>
</template>
