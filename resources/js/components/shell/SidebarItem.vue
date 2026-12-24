<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import HealthCounts from "@components/health/HealthCounts.vue";
import Icon from "@components/icon/Icon.vue";
import { useHealth } from "@shared/health";
import type { NavigationItemData } from "@/generated/types/all";

/**
 * One navigation item of the sidebar: its icon and label, marked as the current page when it is, and its visible children indented below it in the full
 * form. The current page has the selection colour, weight 500 and the brand's marker bar at the sidebar's edge. An item without a link of its own is shown but cannot be followed. The page of an item is fetched while the pointer rests on it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: NavigationItemData;
    currentKey: string | null;
    isMini: boolean;
    depth: number;
}>();

const PREFETCHED_FOR = "5s";

// ----------[ Composables ]----------

const health = useHealth();

// ----------[ Computed ]----------

const isCurrent = computed(() => props.item.key === props.currentKey);

const hasHealth = computed(() => {
    if (!health.value) return false;

    return new URL(health.value.href, window.location.origin).pathname.startsWith(`${props.item.url}/`);
});

const itemClass = computed(() => [
    props.isMini ? "h-7.25 px-2" : "h-8 px-2",
    props.depth > 0 && !props.isMini ? "pl-7" : "",
    isCurrent.value ? "bg-sel font-medium text-text" : "text-text-3",
]);
</script>

<template>
    <template v-if="item.url">
        <Link
            :href="item.entryUrl"
            prefetch
            :cache-for="PREFETCHED_FOR"
            :title="isMini ? item.label : undefined"
            class="relative flex shrink-0 items-center gap-[9px] rounded-button text-body whitespace-nowrap hover:bg-hover hover:text-text-2 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :class="itemClass"
            :aria-current="isCurrent ? 'page' : undefined"
        >
            <template v-if="isCurrent">
                <span
                    aria-hidden="true"
                    data-current-marker
                    class="absolute inset-y-2 -left-2 w-0.5 rounded-full bg-brand"
                ></span>
            </template>
            <template v-if="item.icon">
                <Icon :name="item.icon" :size="16" />
            </template>
            <template v-if="!isMini">
                <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
                <template v-if="hasHealth">
                    <HealthCounts />
                </template>
            </template>
        </Link>
    </template>
    <template v-else>
        <span
            class="flex shrink-0 items-center gap-[9px] rounded-button text-body whitespace-nowrap"
            :class="itemClass"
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
            <SidebarItem :item="child" :current-key="currentKey" :is-mini="isMini" :depth="depth + 1" />
        </template>
    </template>
</template>
