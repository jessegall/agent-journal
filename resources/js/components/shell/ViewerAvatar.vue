<script setup lang="ts">
import { useViewer } from "@/composables/useViewer";

/**
 * The first letters of who is signed in, in a circle.
 */

// ----------[ Setup ]----------

defineProps<{
    large?: boolean;
}>();

// ----------[ Composables ]----------

const { initials } = useViewer();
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
