<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { PluginLineData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginLine from "./PluginLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The releases that wait for their review, each with the way to it.
 */

// ----------[ Setup ]----------

defineProps<{
    releases: readonly PluginLineData[];
}>();
</script>

<template>
    <PluginSection
        :title="translate('plugins.frontend.plugin_add_frame.to_review')"
        :count="releases.length"
    >
        <ul>
            <template v-for="release in releases" :key="release.href">
                <PluginLine icon="plug" :name="release.name" :line="release.line">
                    <SecondaryButton size="touch" :href="release.href">
                        {{ translate("plugins.frontend.plugin_add_frame.review") }}
                    </SecondaryButton>
                </PluginLine>
            </template>
        </ul>
        <template v-if="releases.length === 0">
            <p class="m-0 text-small text-text-3">
                {{ translate("plugins.frontend.plugin_add_frame.none") }}
            </p>
        </template>
    </PluginSection>
</template>
