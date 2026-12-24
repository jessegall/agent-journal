<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The ring beside how a check stands: a tick when it found nothing, a dashed one when it did not finish, and one that
 * turns while it goes on.
 */

// ----------[ Setup ]----------

defineProps<{
    state: "good" | "warn" | "busy";
}>();

const RINGS = {
    good: "border-tone-good text-tone-good",
    warn: "border-dashed border-tone-warn text-tone-warn",
    busy: "animate-spin border-bar-track border-t-tone-work motion-reduce:animate-none",
} as const;
</script>

<template>
    <span
        aria-hidden="true"
        class="grid size-11 flex-none place-items-center rounded-full border-[1.5px]"
        :class="RINGS[state]"
    >
        <template v-if="state !== 'busy'">
            <Icon :name="state === 'good' ? 'tick' : 'alert'" :size="20" />
        </template>
    </span>
</template>
