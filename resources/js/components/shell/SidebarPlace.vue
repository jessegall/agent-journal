<script setup lang="ts">
import { computed } from "vue";
import { useCurrentNavigation } from "@/composables/useCurrentNavigation";
import { useAppContext } from "@/framework/appContext";
import type { NavigationPlaceData } from "@/generated/types/all";
import SidebarItem from "./SidebarItem.vue";
import SidebarRecordRow from "./SidebarRecordRow.vue";

/**
 * What stands at one place of the sidebar: a page, or the rows a domain makes of its records, each with what stands behind it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    place: NavigationPlaceData;
    isMini: boolean;
    depth: number;
}>();

// ----------[ Composables ]----------

const { navigation, navigationRows } = useAppContext();
const { currentKey } = useCurrentNavigation();

// ----------[ Computed ]----------

const item = computed(() => navigation.value.items.find(({ key }) => key === props.place.key));
const rows = computed(() => navigationRows.value[props.place.key] ?? []);
</script>

<template>
    <template v-if="place.holdsRows">
        <SidebarRecordRow
            v-for="row in rows"
            :key="row.url"
            :row="row"
            :place="place.key"
            :is-mini="isMini"
            :depth="depth"
        />
    </template>
    <template v-else-if="item">
        <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="depth" />
    </template>
</template>
