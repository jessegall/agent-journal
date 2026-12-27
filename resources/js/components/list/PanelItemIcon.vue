<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import SiteIcon from "@components/icon/SiteIcon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { PanelItemData } from "@/generated/types/core";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * The icon of an item in a panel, in the size of its list and smaller without a second line, which turns into its next one when the state of the item changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
    size: PanelListSize;
    hasLine: boolean;
}>();

const WIDTHS = { compact: "w-4", normal: "w-8", large: "w-9" };

// ----------[ Computed ]----------

const tile = computed(() => {
    if (props.size === "compact") return { size: "bare", icon: 14 } as const;
    if (props.size === "large") return { size: "lg", icon: 18 } as const;

    return props.hasLine ? ({ size: undefined, icon: 16 } as const) : ({ size: "sm", icon: 13 } as const);
});
</script>

<template>
    <span class="grid flex-none place-items-center" :class="WIDTHS[size]">
        <ListItemIcon :state="item.iconStatus" :state-label="item.iconStatusLabel ?? undefined" :size="tile.size">
            <Transition
                enter-active-class="transition-[opacity,scale,rotate] duration-240 ease-out motion-reduce:transition-none"
                enter-from-class="scale-40 -rotate-90 opacity-0"
                leave-active-class="hidden"
            >
                <template v-if="item.image">
                    <SiteIcon :address="item.image" :size="tile.icon" />
                </template>
                <template v-else-if="item.icon">
                    <Icon
                        :key="item.iconStatus ?? 'none'"
                        :name="item.icon"
                        :size="tile.icon"
                        :state="item.iconStatus"
                    />
                </template>
            </Transition>
        </ListItemIcon>
    </span>
</template>
