<script setup lang="ts">
import { computed } from "vue";
import { initialsOf } from "@shared/initials";
import type { UserItemData } from "@/generated/types/core";

/**
 * The face of a person: their initials in a soft colour of their own, in a dashed ring until they joined, and solid for you.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    user: UserItemData;
}>();

const TINTS = ["--tone-work", "--sx-key", "--tone-subagent", "--sx-lit", "--tone-good"];

// ----------[ Computed ]----------

const look = computed(() => {
    if (!props.user.joinedOn) return "border-[1.5px] border-dashed border-border-3 bg-bg text-text-3";

    return props.user.isYou ? "bg-brand text-on-brand" : "";
});

const tint = computed(() => {
    if (!props.user.joinedOn || props.user.isYou) return undefined;

    const sum = [...props.user.id].reduce((total, letter) => total * 31 + letter.charCodeAt(0), 7) % 9973;
    const color = `var(${TINTS[sum % TINTS.length]})`;

    return {
        background: `color-mix(in srgb, ${color} 18%, var(--bg))`,
        color: `color-mix(in srgb, ${color} 62%, var(--text))`,
    };
});
</script>

<template>
    <span
        class="inline-flex size-11 flex-none items-center justify-center rounded-full text-empty font-medium"
        :class="look"
        :style="tint"
        aria-hidden="true"
        data-person-face
    >
        {{ initialsOf(user.name) }}
    </span>
</template>
