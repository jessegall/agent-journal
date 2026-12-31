<script setup lang="ts">
import ListItemActions from "@components/list/ListItemActions.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * One setup of the System section: its icon with how far the viewer came, which opens it, and the button to start,
 * continue or restart it.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ListPageItemData;
}>();
</script>

<template>
    <SettingsItem :title="item.label" :line="item.line" :href="item.href" :data-list-page-row="item.key">
        <template #lead>
            <ListItemIcon
                :name="item.icon"
                size="lg"
                :state="item.iconStatus"
                :state-label="item.iconStatusLabel ?? undefined"
            />
        </template>
        <ListItemActions :actions="item.actions" />
    </SettingsItem>
</template>
