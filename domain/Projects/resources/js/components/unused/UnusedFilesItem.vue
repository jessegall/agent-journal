<script setup lang="ts">
import Tooltip from "@components/display/Tooltip.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import type { EarlierInstallListItemData, UnusedVolumeListItemData } from "@generated/types/projects";
import EarlierInstall from "./EarlierInstall.vue";

/**
 * A row of Cleanup: one volume of this journal, with its name in Docker on hover, or all an earlier install left.
 */

// ----------[ Setup ]----------

defineProps<{
    item: UnusedVolumeListItemData | EarlierInstallListItemData;
    selected?: boolean;
}>();
</script>

<template>
    <template v-if="'parts' in item"><EarlierInstall :install="item" /></template>
    <template v-else>
        <ListPageItem :item="item" :selected="selected">
            <template #title>
                <Tooltip :text="item.rawName" side="below">{{ item.label }}</Tooltip>
            </template>
        </ListPageItem>
    </template>
</template>
