<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginReleaseLineData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginReleaseLine from "./PluginReleaseLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The releases of a plugin, and the way to add another.
 */

// ----------[ Setup ]----------

defineProps<{
    releases: readonly PluginReleaseLineData[];
    addHref: string;
}>();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_releases.title')" :count="releases.length">
        <template #aside>
            <GhostButton size="small" :href="addHref">
                <Icon name="plus" :size="13" />
                {{ translate("plugins.frontend.plugin_releases.add") }}
            </GhostButton>
        </template>
        <ul>
            <template v-for="release in releases" :key="release.id">
                <PluginReleaseLine :release="release" />
            </template>
        </ul>
    </PluginSection>
</template>
