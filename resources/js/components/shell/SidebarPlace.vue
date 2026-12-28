<script setup lang="ts">
import { computed } from "vue";
import TabCount from "@components/tabs/TabCount.vue";
import { useCurrentNavigation } from "@/composables/useCurrentNavigation";
import { useAppContext } from "@/framework/appContext";
import type { NavigationPlaceData } from "@/generated/types/all";
import SidebarItem from "./SidebarItem.vue";
import SidebarRow from "./SidebarRow.vue";

/**
 * What stands at one place of the sidebar: a page, or the rows a domain makes of its records, each with its number.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    place: NavigationPlaceData;
    isMini: boolean;
    depth: number;
}>();

// ----------[ Composables ]----------

const { navigation, navigationRows } = useAppContext();
const { currentKey, currentUrl } = useCurrentNavigation();

// ----------[ Computed ]----------

const item = computed(() => navigation.value.items.find(({ key }) => key === props.place.key));
const rows = computed(() => navigationRows.value[props.place.key] ?? []);
</script>

<template>
    <template v-if="place.holdsRows">
        <template v-for="row in rows" :key="row.url">
            <SidebarRow
                :href="row.url"
                :icon="row.icon"
                :label="row.label"
                :is-mini="isMini"
                :is-current="row.url === currentUrl"
                :is-indented="depth > 0"
                data-navigation-row
            >
                <template v-if="!isMini && row.count !== null">
                    <TabCount :count="row.count" />
                </template>
            </SidebarRow>
        </template>
    </template>
    <template v-else-if="item">
        <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="depth" />
    </template>
</template>
