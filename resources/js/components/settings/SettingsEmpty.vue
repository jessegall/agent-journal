<script setup lang="ts">
import SettingsBand from "@components/settings/SettingsBand.vue";

/**
 * A part of a settings page with nothing in it yet: what is missing, in the place of the first item, and at the right
 * what adds one.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line?: string | null;
}>();
</script>

<template>
    <SettingsBand data-settings-empty>
        <div class="flex min-h-15 flex-wrap items-center gap-x-4 gap-y-2 py-settings-item">
            <div class="min-w-0 flex-1 basis-40 text-text-3">
                <p class="m-0 text-body">{{ title }}</p>
                <template v-if="line">
                    <p class="m-0 max-w-160 text-field">{{ line }}</p>
                </template>
            </div>
            <template v-if="$slots.default">
                <div class="ml-auto flex flex-none items-center gap-2" data-settings-end><slot /></div>
            </template>
        </div>
    </SettingsBand>
</template>
