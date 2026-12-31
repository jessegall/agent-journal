<script setup lang="ts">
import SetupItem from "./SetupItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import type { SetupsData, VersionData } from "@/generated/types/core";
import VersionSummary from "./VersionSummary.vue";

/**
 * The System section above its settings: the journal's version with Update now, then every setup with how far the
 * viewer came and the way to start, continue or restart it.
 */

// ----------[ Setup ]----------

defineProps<{
    version: VersionData;
    setups: SetupsData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div data-system-summary>
        <VersionSummary :version="version" />
        <SettingsSection :title="setups.title" :line="setups.note" data-setups>
            <template v-for="item in setups.items" :key="item.key">
                <SetupItem :item="item" />
            </template>
        </SettingsSection>
    </div>
</template>
