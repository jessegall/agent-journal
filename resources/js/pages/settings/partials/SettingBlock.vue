<script setup lang="ts">
import SettingControl from "./SettingControl.vue";
import type { SettingData } from "@/generated/types/core";

/**
 * A few settings in one framed block, under their label and line when they have them.
 */

// ----------[ Setup ]----------

defineProps<{
    settings: SettingData[];
    label?: string | null;
    line?: string | null;
}>();
</script>

<template>
    <section class="flex flex-col gap-2">
        <template v-if="label">
            <h3 class="px-0.5 text-small font-semibold text-text-2" data-settings-label>{{ label }}</h3>
        </template>
        <template v-if="line">
            <p class="px-0.5 text-small text-text-3">{{ line }}</p>
        </template>
        <div class="rounded-card border border-line">
            <template v-for="setting in settings" :key="setting.key">
                <SettingControl :setting="setting" />
            </template>
        </div>
    </section>
</template>
