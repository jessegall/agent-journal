<script setup lang="ts">
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
import { initialsOf } from "@shared/initials";

/**
 * The first letters of a user or an agent, in a small circle; an empty quiet circle while there is nobody.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string | null;
}>();
</script>

<template>
    <template v-if="name">
        <InitialsAvatar :initials="initialsOf(name)" class="size-4.5 bg-chip font-semibold text-text-2" />
    </template>
    <template v-else>
        <span
            aria-hidden="true"
            class="size-4.5 flex-none rounded-full border border-dashed border-border-3"
            data-avatar-empty
        />
    </template>
</template>
