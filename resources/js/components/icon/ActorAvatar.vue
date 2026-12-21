<script setup lang="ts">
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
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
    <InitialsAvatar :initials="initialsOf(name)" class="size-4.5 bg-chip text-[9px] font-semibold text-text-2" />
</template>
