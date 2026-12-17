<script setup lang="ts">
/**
 * A line across its place with a short word in its middle, such as or between two ways to go on.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <p
        class="m-0 flex items-center gap-2.5 text-small text-text-3 before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line"
        data-text-divider
    >
        {{ text }}
    </p>
</template>
