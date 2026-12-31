<script setup lang="ts">
import { computed } from "vue";
import CountBadge from "@components/display/CountBadge.vue";
import Icon from "@components/icon/Icon.vue";
import TabCount from "@components/tabs/TabCount.vue";
import { useAppContext } from "@/framework/appContext";
import type { NavigationItemData } from "@/generated/types/all";
import { useSidebarMini } from "./sidebarMini";
import SidebarRow from "./SidebarRow.vue";

/**
 * One page of the navigation as a row of the sidebar, marked while it is open, with its own pages indented below it in the
 * wide sidebar. An item without an address is shown but opens nothing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: NavigationItemData;
    currentKey: string | null;
    depth: number;
}>();

// ----------[ Composables ]----------

const { navigationCounts } = useAppContext();
const isMini = useSidebarMini();

// ----------[ Computed ]----------

const isCurrent = computed(() => props.item.key === props.currentKey);
const number = computed(() => navigationCounts.value[props.item.key]);
const hint = computed(() => number.value?.hint ?? undefined);
const indent = computed(() => (props.depth > 0 && !isMini.value ? "pl-7 max-[760px]:pl-9" : undefined));
</script>

<template>
    <template v-if="item.url">
        <SidebarRow
            :href="item.entryUrl"
            :icon="item.icon"
            :label="item.label"
            :is-mini="isMini"
            :is-current="isCurrent"
            :depth="Math.min(depth, 1)"
            :hint="hint"
        >
            <template v-if="number">
                <template v-if="number.waitsOnViewer">
                    <span class="inline-flex" :class="{ 'absolute -top-0.5 right-0': isMini }" data-waiting-count>
                        <CountBadge :count="number.count" />
                        <span class="sr-only">{{ number.hint ?? number.count }}</span>
                    </span>
                </template>
                <template v-else-if="!isMini">
                    <TabCount :count="number.count" />
                    <span class="sr-only">{{ number.hint }}</span>
                </template>
            </template>
        </SidebarRow>
    </template>
    <template v-else>
        <span
            class="flex h-7 flex-none items-center gap-[9px] px-2 text-body whitespace-nowrap text-text-3 max-[760px]:h-11 max-[760px]:gap-3 max-[760px]:px-3 max-[760px]:text-empty"
            :class="indent"
            aria-disabled="true"
        >
            <template v-if="item.icon">
                <Icon :name="item.icon" :size="16" />
            </template>
            <template v-if="!isMini">
                <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
            </template>
        </span>
    </template>
    <template v-if="!isMini">
        <template v-for="child in item.children" :key="child.key">
            <SidebarItem :item="child" :current-key="currentKey" :depth="depth + 1" />
        </template>
    </template>
</template>
