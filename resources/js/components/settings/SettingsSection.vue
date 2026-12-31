<script setup lang="ts">
import SettingsLabel from "@components/settings/SettingsLabel.vue";

/**
 * A part of a settings page: its title with how many it holds, a line under it and at the right what can be done, and
 * below its own line what it holds. Without a title only what it holds.
 */

// ----------[ Setup ]----------

defineProps<{
    title?: string | null;
    line?: string | null;
    count?: number | null;
}>();

defineSlots<{
    default?: () => unknown;
    lead?: () => unknown;
    actions?: () => unknown;
}>();
</script>

<template>
    <section :aria-label="title ?? undefined" data-settings-section>
        <template v-if="title">
            <SettingsLabel :title="title" :line="line" :count="count">
                <template v-if="$slots.lead" #lead><slot name="lead" /></template>
                <template v-if="$slots.actions" #actions><slot name="actions" /></template>
            </SettingsLabel>
        </template>
        <slot />
    </section>
</template>
