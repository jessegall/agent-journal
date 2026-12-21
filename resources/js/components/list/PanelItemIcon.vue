<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { PanelItemData } from "@/generated/types/core";
import { isLargeItem } from "@shared/panelItems";

/**
 * The icon of an item in a panel, large or small, which turns into its next one when the state of the item changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
}>();

// ----------[ Computed ]----------

const isLarge = computed(() => isLargeItem(props.item));
</script>

<template>
    <span class="grid w-8 flex-none place-items-center">
        <ListItemIcon
            :state="item.iconStatus"
            :state-label="item.iconStatusLabel ?? undefined"
            :size="isLarge ? undefined : 'sm'"
        >
            <Transition
                enter-active-class="transition-[opacity,scale,rotate] duration-240 ease-out motion-reduce:transition-none"
                enter-from-class="scale-40 -rotate-90 opacity-0"
                leave-active-class="hidden"
            >
                <template v-if="item.icon">
                    <Icon
                        :key="item.iconStatus ?? 'none'"
                        :name="item.icon"
                        :size="isLarge ? 16 : 13"
                        :state="item.iconStatus"
                    />
                </template>
            </Transition>
        </ListItemIcon>
    </span>
</template>
