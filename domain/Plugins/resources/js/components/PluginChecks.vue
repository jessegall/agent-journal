<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import type { PluginCheckData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginLine from "./PluginLine.vue";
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
                    <PluginLine icon="tick" :name="check.id">
                        <template #under>
                            <span class="mt-1 flex flex-wrap gap-1">
                                <Chip v-for="path in check.paths" :key="path" variant="filled" class="font-mono">
                                    {{ path }}
                                </Chip>
                            </span>
                        </template>
                    </PluginLine>
                </template>
            </ul>
        </PluginSection>
    </template>
</template>
