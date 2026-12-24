<script setup lang="ts">
import type { PluginCheckData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginCheckLine from "./PluginCheckLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The checks of a release, each with the files it reads; nothing for a release without checks.
 */

// ----------[ Setup ]----------

defineProps<{
    checks: readonly PluginCheckData[];
}>();
</script>

<template>
    <template v-if="checks.length > 0">
        <PluginSection :title="translate('plugins.frontend.plugin_checks.title')" :count="checks.length">
            <ul>
                <template v-for="check in checks" :key="check.id">
                    <PluginCheckLine :check="check" />
                </template>
            </ul>
        </PluginSection>
    </template>
</template>
