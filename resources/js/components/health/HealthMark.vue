<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { HealthStatus } from "@/generated/types/core";

/**
 * How a measure of the journal's health stands, as an icon: over its limit, near it, or kept quiet; nothing for a fine
 * one.
 */

// ----------[ Setup ]----------

defineProps<{
    state: HealthStatus;
}>();

const STYLES = {
    over: { icon: "alert", color: "text-danger" },
    near: { icon: "warning", color: "text-tone-warn" },
    ignored: { icon: "alert", color: "text-text-4" },
} as const;
</script>

<template>
    <span class="flex size-4 flex-none items-center justify-center" aria-hidden="true">
        <template v-if="state !== 'fine'">
            <Icon :name="STYLES[state].icon" :size="14" :class="STYLES[state].color" />
        </template>
    </span>
</template>
