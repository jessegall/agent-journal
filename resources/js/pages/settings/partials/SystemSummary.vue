<script setup lang="ts">
import SettingGroup from "@components/display/SettingGroup.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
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
    <div class="flex flex-col gap-6 pt-6" data-system-summary>
        <VersionSummary class="px-settings" :version="version" />
        <div class="flex flex-col gap-2" data-setups>
            <SettingGroup :title="setups.title">
                <div class="px-settings-item">
                    <template v-for="item in setups.items" :key="item.key">
                        <ListPageItem :item="item" />
                    </template>
                </div>
            </SettingGroup>
            <p class="px-settings text-small text-text-3">{{ setups.note }}</p>
        </div>
    </div>
</template>
