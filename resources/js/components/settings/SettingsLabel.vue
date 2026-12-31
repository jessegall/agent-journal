<script setup lang="ts">
import SettingsBand from "@components/settings/SettingsBand.vue";

/**
 * The heading of a part of a settings page: its title with how many the part holds, a line under it and at the right
 * what can be done.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line?: string | null;
    count?: number | null;
}>();

defineSlots<{
    lead?: () => unknown;
    actions?: () => unknown;
}>();
</script>

<template>
    <SettingsBand data-settings-label>
        <header class="flex min-h-15.5 items-center gap-2 pt-6 pb-2.5">
            <slot name="lead" />
            <div class="min-w-0 flex-1">
                <h3 class="m-0 text-body font-semibold text-text">
                    {{ title }}
                    <template v-if="count">
                        <span class="ml-1 font-normal text-text-3 tabular-nums" data-section-count>{{ count }}</span>
                    </template>
                </h3>
                <template v-if="line">
                    <p class="m-0 max-w-160 text-field text-text-3">{{ line }}</p>
                </template>
            </div>
            <template v-if="$slots.actions">
                <div class="flex flex-none items-center gap-2" data-settings-end><slot name="actions" /></div>
            </template>
        </header>
    </SettingsBand>
</template>
