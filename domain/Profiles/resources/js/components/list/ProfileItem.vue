<script setup lang="ts">
import Tooltip from "@components/display/Tooltip.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { CornerMark } from "@components/icon/cornerMarks";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import ListPageItemTitle from "@components/list/ListPageItemTitle.vue";
import type { ProfileListItemData } from "@generated/types/profiles";

/** A profile's name, model and origin in the profile list. */

// ----------[ Setup ]----------

defineProps<{
    item: ProfileListItemData;
}>();
</script>

<template>
    <ListPageItem :item="item">
        <template #lead>
            <Tooltip
                :text="item.origin?.label ?? item.tooltip ?? ''"
                :line="item.origin ? (item.tooltip ?? undefined) : undefined"
                :disabled="!item.origin && !item.tooltip"
            >
                <ListItemIcon :name="item.icon">
                    <DriverIcon v-if="item.driverMark" :mark="item.driverMark" is-monochrome />
                    <Icon v-else :name="item.icon" :size="16" />
                    <IconCornerMark
                        v-if="item.origin"
                        :mark="item.origin.mark as CornerMark"
                        :label="item.origin.label"
                        hide-title
                    />
                </ListItemIcon>
            </Tooltip>
        </template>
        <template #title><ListPageItemTitle :item="item" quiet-detail medium-name /></template>
    </ListPageItem>
</template>
