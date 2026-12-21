<script setup lang="ts">
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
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
    <InitialsAvatar
        :initials="initials"
        class="bg-chip text-meta font-medium text-text"
        :class="large ? 'size-8' : 'size-7'"
    />
</template>
