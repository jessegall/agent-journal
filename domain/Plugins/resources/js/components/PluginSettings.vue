<script setup lang="ts">
import type { PluginSettingData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";
import PluginSetting from "./PluginSetting.vue";

/**
 * The settings the release declares, each changed in place; nothing for a release without settings.
 */

// ----------[ Setup ]----------

defineProps<{
    fields: readonly PluginSettingData[];
    disabled: boolean;
}>();
</script>

<template>
    <template v-if="fields.length > 0">
        <PluginSection :title="translate('plugins.frontend.plugin_settings.title')" :count="fields.length">
            <div class="divide-y divide-line">
                <template v-for="field in fields" :key="field.key">
                    <PluginSetting :field="field" :disabled="disabled" />
                </template>
            </div>
        </PluginSection>
    </template>
</template>
