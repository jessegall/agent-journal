<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
import type { DriverMarkData } from "@generated/types/core";
import { initialsOf } from "@shared/initials";

/**
 * The first letters of a user or an agent in a small circle, or an agent's driver mark when that is known; an empty quiet
 * circle while there is nobody.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        name: string | null;
        mark?: DriverMarkData | null;
    }>(),
    {
        mark: null,
    },
);
</script>

<template>
    <template v-if="mark">
        <span aria-hidden="true" class="grid size-4.5 flex-none place-items-center rounded-[5px] bg-chip text-text-2">
            <DriverIcon :mark="mark" :size="12" />
        </span>
    </template>
    <template v-else-if="name">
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
